<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Services\QrisGateway;
use App\Services\QrisPaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class QrisWebhookController extends Controller
{
    public function __invoke(
        Request $request,
        QrisGateway $gateway,
        QrisPaymentService $payments,
    ): JsonResponse {
        $notification = $request->all();
        abort_unless($gateway->hasValidSignature($notification), 403, 'Signature Midtrans tidak valid.');

        $transaction = Transaction::query()
            ->where('gateway_ref', $notification['order_id'])
            ->first();

        abort_unless($transaction, 404, 'Transaksi tidak ditemukan.');
        abort_unless(
            (float) ($notification['gross_amount'] ?? -1) === (float) $transaction->total_amount,
            403,
            'Nominal notifikasi tidak sesuai.'
        );

        $status = $notification['transaction_status'] ?? null;
        $targetStatus = match ($status) {
            'settlement' => 'paid',
            'capture' => ($notification['fraud_status'] ?? null) === 'accept' ? 'paid' : null,
            'expire' => 'expired',
            'cancel', 'deny' => 'cancelled',
            default => null,
        };

        if ($targetStatus) {
            $payments->transition(
                $transaction,
                $targetStatus,
                'webhook',
                'Notifikasi Midtrans: '.(string) $status,
            );
        }

        return response()->json(['received' => true]);
    }
}
