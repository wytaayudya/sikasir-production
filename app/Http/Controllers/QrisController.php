<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Services\QrisGateway;
use App\Services\QrisPaymentService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class QrisController extends Controller
{
    public function image(Request $request, Transaction $transaction, QrisGateway $gateway): HttpResponse
    {
        $this->authorizeTransaction($request, $transaction);
        abort_unless($transaction->payment_method === 'qris' && $transaction->payment_status === 'pending', 404);

        try {
            $image = $gateway->qrImage($transaction->qris_payload);
        } catch (ConnectionException|RequestException|RuntimeException $exception) {
            Log::warning('Midtrans QRIS image fetch failed.', [
                'transaction_id' => $transaction->id,
                'error' => $exception->getMessage(),
            ]);

            abort(502, 'QR pembayaran belum dapat dimuat. Coba muat ulang halaman.');
        }

        $contentType = (string) $image->header('Content-Type', '');
        abort_unless(str_starts_with($contentType, 'image/'), 502, 'Gateway tidak mengembalikan gambar QR.');

        return response($image->body(), 200, [
            'Content-Type' => $contentType,
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function status(Request $request, Transaction $transaction): JsonResponse
    {
        $this->authorizeTransaction($request, $transaction);

        if ($transaction->payment_status === 'paid'
            && (int) $request->session()->get('pos_qris_transaction_id') === $transaction->id) {
            $request->session()->forget(['pos_cart', 'pos_hold_id', 'pos_qris_transaction_id']);
        }

        return response()->json([
            'payment_status' => $transaction->payment_status,
            'expires_at' => $transaction->qris_expires_at?->toIso8601String(),
            'receipt_url' => $transaction->payment_status === 'paid' ? route('pos.receipt', $transaction) : null,
        ]);
    }

    public function check(
        Request $request,
        Transaction $transaction,
        QrisGateway $gateway,
        QrisPaymentService $payments,
    ): JsonResponse {
        $this->authorizeTransaction($request, $transaction);

        if ($transaction->payment_status !== 'pending') {
            return $this->status($request, $transaction->fresh());
        }

        try {
            $gatewayStatus = $gateway->checkStatus($transaction->gateway_ref);
        } catch (ConnectionException|RequestException|RuntimeException $exception) {
            Log::warning('Midtrans QRIS status check failed.', [
                'transaction_id' => $transaction->id,
                'error' => $exception->getMessage(),
            ]);

            return response()->json(['message' => 'Status belum dapat diperiksa dari gateway. Coba kembali.'], 502);
        }

        if ((string) ($gatewayStatus['order_id'] ?? '') !== $transaction->gateway_ref
            || (float) ($gatewayStatus['gross_amount'] ?? -1) !== (float) $transaction->total_amount) {
            return response()->json(['message' => 'Respons status gateway tidak cocok dengan transaksi.'], 502);
        }

        $targetStatus = $this->mapGatewayStatus($gatewayStatus);
        if ($targetStatus) {
            $payments->transition($transaction, $targetStatus, 'cashier', 'Status dikonfirmasi langsung melalui API Midtrans.');
        }

        return $this->status($request, $transaction->fresh());
    }

    public function cancel(
        Request $request,
        Transaction $transaction,
        QrisGateway $gateway,
        QrisPaymentService $payments,
    ): JsonResponse {
        $this->authorizeTransaction($request, $transaction);

        if ($transaction->payment_status !== 'pending') {
            return response()->json(['message' => 'Transaksi ini tidak lagi menunggu pembayaran.'], 409);
        }

        try {
            $gatewayStatus = $gateway->cancel($transaction->gateway_ref);
        } catch (ConnectionException|RequestException|RuntimeException $exception) {
            Log::warning('Midtrans QRIS cancellation failed.', [
                'transaction_id' => $transaction->id,
                'error' => $exception->getMessage(),
            ]);

            return response()->json(['message' => 'Pembatalan belum dikonfirmasi gateway. Coba cek status.'], 502);
        }

        if ((string) ($gatewayStatus['order_id'] ?? '') !== $transaction->gateway_ref
            || (float) ($gatewayStatus['gross_amount'] ?? -1) !== (float) $transaction->total_amount) {
            return response()->json(['message' => 'Respons pembatalan gateway tidak cocok dengan transaksi.'], 502);
        }

        $targetStatus = $this->mapGatewayStatus($gatewayStatus);
        if ($targetStatus) {
            $payments->transition($transaction, $targetStatus, 'cashier', 'Hasil pembatalan dikonfirmasi oleh API Midtrans.');
        }

        return $this->status($request, $transaction->fresh());
    }

    private function authorizeTransaction(Request $request, Transaction $transaction): void
    {
        $user = $request->user();
        abort_unless(
            $user && ($user->isAdmin() || ($user->isKasir() && $transaction->cashier_id === $user->id)),
            403
        );

    }

    private function mapGatewayStatus(array $gatewayStatus): ?string
    {
        $status = $gatewayStatus['transaction_status'] ?? null;

        if ($status === 'settlement'
            || ($status === 'capture' && ($gatewayStatus['fraud_status'] ?? null) === 'accept')) {
            return 'paid';
        }
        if ($status === 'expire') {
            return 'expired';
        }
        if (in_array($status, ['cancel', 'deny'], true)) {
            return 'cancelled';
        }

        return null;
    }
}
