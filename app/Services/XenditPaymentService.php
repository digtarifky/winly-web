<?php

namespace App\Services;

use App\Models\Competition;
use App\Models\PaymentTransaction;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

class XenditPaymentService
{
    /**
     * Daftar harga resmi publikasi lomba berdasarkan tingkat lomba (server-side source of truth).
     */
    public const COMPETITION_PUBLISH_PRICES = [
        'kota' => 25000,
        'umum' => 25000,
        'provinsi' => 50000,
        'nasional' => 100000,
        'internasional' => 250000,
    ];

    /**
     * Ambil biaya publikasi lomba dari konstanta server berdasarkan tingkat lomba.
     */
    public static function getCompetitionPublishAmount(?string $tingkatLomba): int
    {
        $key = strtolower(trim((string) $tingkatLomba));

        return self::COMPETITION_PUBLISH_PRICES[$key] ?? 0;
    }

    /**
     * Buat invoice pembayaran baru via Xendit Invoice API v2 (atau kembalikan invoice PENDING yang masih aktif).
     */
    public function createInvoice(
        User $user,
        string $paymentType,
        int $referenceId,
        int $expectedAmount,
        string $description,
        string $successUrl,
        string $failureUrl
    ): PaymentTransaction {
        if ($expectedAmount <= 0) {
            throw new InvalidArgumentException('Nominal pembayaran harus lebih besar dari nol.');
        }

        if (! in_array($paymentType, [
            PaymentTransaction::TYPE_REGISTRATION,
            PaymentTransaction::TYPE_COMPETITION_PUBLISH,
        ], true)) {
            throw new InvalidArgumentException('Tipe pembayaran tidak valid.');
        }

        $alreadyPaid = PaymentTransaction::where('payment_type', $paymentType)
            ->where('reference_id', $referenceId)
            ->where('status', PaymentTransaction::STATUS_PAID)
            ->latest()
            ->first();

        if ($alreadyPaid) {
            return $alreadyPaid;
        }

        $existingPending = PaymentTransaction::where('payment_type', $paymentType)
            ->where('reference_id', $referenceId)
            ->where('user_id', $user->id)
            ->where('status', PaymentTransaction::STATUS_PENDING)
            ->latest()
            ->first();

        if ($existingPending && ! empty($existingPending->invoice_url) && (int) $existingPending->amount === $expectedAmount) {
            if ($existingPending->created_at && $existingPending->created_at->gt(now()->subMinutes(55))) {
                return $existingPending;
            }

            if (! empty($existingPending->xendit_invoice_id)) {
                $synced = $this->verifyAndSyncInvoice($existingPending);
                if ($synced->isPaid() || ($synced->isPending() && ! empty($synced->invoice_url))) {
                    return $synced;
                }
            }
        }

        $secretKey = trim((string) config('services.xendit.secret_key', ''));
        if ($secretKey === '') {
            throw new RuntimeException('Konfigurasi Xendit secret key belum diatur.');
        }

        $baseUrl = rtrim((string) config('services.xendit.base_url', 'https://api.xendit.co'), '/');
        $transactionId = (string) Str::uuid();
        $prefix = $paymentType === PaymentTransaction::TYPE_REGISTRATION ? 'WINLY-REG-' : 'WINLY-COMP-';
        $externalId = $prefix . Str::uuid()->toString();

        $resolvedSuccessUrl = str_replace(['{transaction}', '__TRANSACTION_ID__'], $transactionId, $successUrl);
        $resolvedFailureUrl = str_replace(['{transaction}', '__TRANSACTION_ID__'], $transactionId, $failureUrl);

        $response = Http::withBasicAuth($secretKey, '')
            ->acceptJson()
            ->asJson()
            ->timeout(15)
            ->post($baseUrl . '/v2/invoices', [
                'external_id' => $externalId,
                'amount' => $expectedAmount,
                'payer_email' => $user->email,
                'description' => Str::limit($description, 255, ''),
                'currency' => 'IDR',
                'invoice_duration' => 3600,
                'success_redirect_url' => $resolvedSuccessUrl,
                'failure_redirect_url' => $resolvedFailureUrl,
            ]);

        if (! $response->successful()) {
            Log::error('Xendit createInvoice HTTP failure', [
                'status' => $response->status(),
                'payment_type' => $paymentType,
                'reference_id' => $referenceId,
                'user_id' => $user->id,
                'error_code' => $response->json('error_code'),
            ]);

            throw new RuntimeException('Gagal membuat invoice pada layanan pembayaran.');
        }

        $invoiceId = $response->json('id');
        $invoiceUrl = $response->json('invoice_url');

        if (! is_string($invoiceId) || $invoiceId === '' || ! is_string($invoiceUrl) || $invoiceUrl === '') {
            Log::error('Xendit createInvoice invalid payload', [
                'payment_type' => $paymentType,
                'reference_id' => $referenceId,
                'user_id' => $user->id,
            ]);

            throw new RuntimeException('Respon layanan pembayaran tidak valid.');
        }

        $transaction = new PaymentTransaction([
            'external_id' => $externalId,
            'user_id' => $user->id,
            'payment_type' => $paymentType,
            'reference_id' => $referenceId,
            'xendit_invoice_id' => $invoiceId,
            'invoice_url' => $invoiceUrl,
            'amount' => $expectedAmount,
            'status' => PaymentTransaction::STATUS_PENDING,
        ]);
        $transaction->id = $transactionId;
        $transaction->save();

        return $transaction;
    }

    /**
     * Verifikasi langsung ke server Xendit (server-to-server) dan sinkronisasi status transaksi secara atomik.
     */
    public function verifyAndSyncInvoice(PaymentTransaction $transaction): PaymentTransaction
    {
        if (empty($transaction->xendit_invoice_id)) {
            throw new RuntimeException('ID invoice Xendit tidak tersedia untuk transaksi ini.');
        }

        $secretKey = trim((string) config('services.xendit.secret_key', ''));
        if ($secretKey === '') {
            throw new RuntimeException('Konfigurasi Xendit secret key belum diatur.');
        }

        $baseUrl = rtrim((string) config('services.xendit.base_url', 'https://api.xendit.co'), '/');

        $response = Http::withBasicAuth($secretKey, '')
            ->acceptJson()
            ->timeout(15)
            ->get($baseUrl . '/v2/invoices/' . urlencode($transaction->xendit_invoice_id));

        if (! $response->successful()) {
            Log::error('Xendit verifyAndSyncInvoice HTTP failure', [
                'status' => $response->status(),
                'transaction_id' => $transaction->id,
                'xendit_invoice_id' => $transaction->xendit_invoice_id,
                'error_code' => $response->json('error_code'),
            ]);

            throw new RuntimeException('Gagal memverifikasi status invoice ke layanan pembayaran.');
        }

        $remoteExternalId = (string) ($response->json('external_id') ?? '');
        $remoteStatus = strtoupper((string) ($response->json('status') ?? ''));
        $remotePaidAmount = (int) round((float) ($response->json('paid_amount') ?? 0));

        if ($remoteExternalId === '' || ! hash_equals($transaction->external_id, $remoteExternalId)) {
            Log::warning('Xendit external_id mismatch during verification', [
                'transaction_id' => $transaction->id,
                'expected_external_id' => $transaction->external_id,
                'remote_external_id' => $remoteExternalId,
            ]);

            throw new RuntimeException('Data verifikasi invoice tidak cocok.');
        }

        return DB::transaction(function () use ($transaction, $remoteStatus, $remotePaidAmount): PaymentTransaction {
            /** @var PaymentTransaction $locked */
            $locked = PaymentTransaction::where('id', $transaction->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status === PaymentTransaction::STATUS_PAID) {
                return $locked;
            }

            if (in_array($remoteStatus, ['PAID', 'SETTLED'], true)) {
                if ($remotePaidAmount < (int) $locked->amount) {
                    Log::warning('Xendit paid_amount is less than expected transaction amount', [
                        'transaction_id' => $locked->id,
                        'expected_amount' => (int) $locked->amount,
                        'paid_amount' => $remotePaidAmount,
                    ]);

                    return $locked;
                }

                $locked->update([
                    'status' => PaymentTransaction::STATUS_PAID,
                    'paid_at' => now(),
                ]);

                $this->applyPaidEffect($locked);

                return $locked->fresh();
            }

            if ($remoteStatus === 'EXPIRED') {
                $locked->update([
                    'status' => PaymentTransaction::STATUS_EXPIRED,
                ]);

                return $locked->fresh();
            }

            if ($remoteStatus === 'FAILED') {
                $locked->update([
                    'status' => PaymentTransaction::STATUS_FAILED,
                ]);

                return $locked->fresh();
            }

            return $locked;
        });
    }

    /**
     * Terapkan perubahan status bisnis secara idempotent setelah pembayaran diverifikasi PAID oleh Xendit.
     */
    protected function applyPaidEffect(PaymentTransaction $transaction): void
    {
        if ($transaction->payment_type === PaymentTransaction::TYPE_REGISTRATION) {
            $registration = Registration::with('field')
                ->where('id', $transaction->reference_id)
                ->lockForUpdate()
                ->first();

            if (! $registration) {
                Log::warning('Registration not found when syncing paid Xendit transaction', [
                    'transaction_id' => $transaction->id,
                    'reference_id' => $transaction->reference_id,
                ]);

                return;
            }

            if ($registration->status_pembayaran !== 'sukses') {
                $registration->update([
                    'status_pembayaran' => 'sukses',
                ]);
            }

            $competitionId = $registration->field?->competition_id;
            if ($competitionId && ! DB::table('transactions')->where('kode_transaksi', $transaction->external_id)->exists()) {
                DB::table('transactions')->insert([
                    'user_id' => $transaction->user_id,
                    'competition_id' => $competitionId,
                    'kode_transaksi' => $transaction->external_id,
                    'tipe_transaksi' => 'pendaftaran_lomba',
                    'total_bayar' => $transaction->amount,
                    'status_pembayaran' => 'berhasil',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            return;
        }

        if ($transaction->payment_type === PaymentTransaction::TYPE_COMPETITION_PUBLISH) {
            $competition = Competition::where('id', $transaction->reference_id)
                ->lockForUpdate()
                ->first();

            if (! $competition) {
                Log::warning('Competition not found when syncing paid Xendit transaction', [
                    'transaction_id' => $transaction->id,
                    'reference_id' => $transaction->reference_id,
                ]);

                return;
            }

            if ($competition->status !== 'aktif') {
                $competition->update([
                    'status' => 'aktif',
                ]);
            }

            if (! DB::table('transactions')->where('kode_transaksi', $transaction->external_id)->exists()) {
                DB::table('transactions')->insert([
                    'user_id' => $transaction->user_id,
                    'competition_id' => $competition->id,
                    'kode_transaksi' => $transaction->external_id,
                    'tipe_transaksi' => 'publikasi_lomba',
                    'total_bayar' => $transaction->amount,
                    'status_pembayaran' => 'berhasil',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }
}
