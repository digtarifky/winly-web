<?php

namespace App\Http\Controllers;

use App\Models\PaymentTransaction;
use App\Services\XenditPaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class PaymentCallbackController extends Controller
{
    /**
     * Redirect sukses dari browser setelah pembayaran di Xendit.
     * Wajib verifikasi kepemilikan (anti-IDOR) dan sinkronisasi server-to-server ke Xendit.
     */
    public function success(
        Request $request,
        PaymentTransaction $transaction,
        XenditPaymentService $xenditService
    ): RedirectResponse {
        if ((int) $transaction->user_id !== (int) Auth::id()) {
            Log::warning('IDOR attempt detected on payment success callback', [
                'user_id' => Auth::id(),
                'transaction_id' => $transaction->id,
                'owner_id' => $transaction->user_id,
                'ip' => $request->ip(),
            ]);

            abort(403, 'Akses ditolak.');
        }

        try {
            $synced = $xenditService->verifyAndSyncInvoice($transaction);
        } catch (\Throwable $e) {
            Log::error('Payment callback verification failed', [
                'user_id' => Auth::id(),
                'transaction_id' => $transaction->id,
                'exception' => get_class($e),
                'message' => $e->getMessage(),
            ]);

            return $this->redirectToPaymentPage($transaction)
                ->with('error', 'Terjadi kendala saat memverifikasi status pembayaran. Silakan klik "Cek Status Pembayaran" beberapa saat lagi.');
        }

        if ($synced->isPaid()) {
            if ($synced->payment_type === PaymentTransaction::TYPE_COMPETITION_PUBLISH) {
                return redirect()->route('penyelenggara.dashboard')
                    ->with('success', 'Pembayaran publikasi berhasil diverifikasi! Lomba Anda sekarang AKTIF.');
            }

            return redirect()->route('pesanan')
                ->with('success', 'Pembayaran berhasil diverifikasi! Pendaftaran lomba Anda telah aktif.');
        }

        if ($synced->status === PaymentTransaction::STATUS_EXPIRED) {
            return $this->redirectToPaymentPage($synced)
                ->with('error', 'Tagihan pembayaran telah kedaluwarsa. Silakan klik "Bayar Sekarang" untuk membuat tagihan baru.');
        }

        return $this->redirectToPaymentPage($synced)
            ->with('warning', 'Pembayaran belum terkonfirmasi lunas oleh sistem. Silakan selesaikan pembayaran atau cek status beberapa saat lagi.');
    }

    /**
     * Redirect gagal/kedaluwarsa dari browser setelah dari halaman pembayaran Xendit.
     */
    public function failed(
        Request $request,
        PaymentTransaction $transaction,
        XenditPaymentService $xenditService
    ): RedirectResponse {
        if ((int) $transaction->user_id !== (int) Auth::id()) {
            Log::warning('IDOR attempt detected on payment failed callback', [
                'user_id' => Auth::id(),
                'transaction_id' => $transaction->id,
                'owner_id' => $transaction->user_id,
                'ip' => $request->ip(),
            ]);

            abort(403, 'Akses ditolak.');
        }

        try {
            $xenditService->verifyAndSyncInvoice($transaction);
        } catch (\Throwable $e) {
            Log::error('Payment failed-callback sync error', [
                'user_id' => Auth::id(),
                'transaction_id' => $transaction->id,
                'exception' => get_class($e),
                'message' => $e->getMessage(),
            ]);
        }

        return $this->redirectToPaymentPage($transaction)
            ->with('error', 'Pembayaran dibatalkan atau kedaluwarsa. Anda dapat mencoba kembali melalui tombol "Bayar Sekarang".');
    }

    private function redirectToPaymentPage(PaymentTransaction $transaction): RedirectResponse
    {
        if ($transaction->payment_type === PaymentTransaction::TYPE_COMPETITION_PUBLISH) {
            return redirect()->route('penyelenggara.payment', $transaction->reference_id);
        }

        return redirect()->route('peserta.payment', $transaction->reference_id);
    }
}
