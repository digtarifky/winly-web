<?php

namespace App\Http\Controllers;

use App\Models\PaymentTransaction;
use App\Services\XenditPaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class XenditWebhookController extends Controller
{
    public function handle(Request $request, XenditPaymentService $xenditService): JsonResponse
    {
        $callbackToken = (string) $request->header('x-callback-token', '');
        $expectedToken = (string) config('services.xendit.webhook_token', '');

        if ($expectedToken === '' || $callbackToken === '' || ! hash_equals($expectedToken, $callbackToken)) {
            Log::warning('Xendit webhook invalid token', [
                'ip' => $request->ip(),
            ]);

            return response()->json(['message' => 'Forbidden'], 403);
        }

        $externalId = (string) $request->input('external_id', '');
        $invoiceId = (string) $request->input('id', '');

        if ($externalId === '' || $invoiceId === '') {
            return response()->json(['message' => 'Not Found'], 404);
        }

        $transaction = PaymentTransaction::where('external_id', $externalId)
            ->where('xendit_invoice_id', $invoiceId)
            ->first();

        if (! $transaction) {
            return response()->json(['message' => 'Not Found'], 404);
        }

        try {
            $xenditService->verifyAndSyncInvoice($transaction);
        } catch (\Throwable $e) {
            Log::error('Xendit webhook sync failed', [
                'transaction_id' => $transaction->id,
                'external_id' => $transaction->external_id,
                'exception' => get_class($e),
                'message' => $e->getMessage(),
            ]);

            return response()->json(['message' => 'Unable to process webhook'], 500);
        }

        return response()->json(['message' => 'OK'], 200);
    }
}
