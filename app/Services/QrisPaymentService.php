<?php

namespace App\Services;

use App\Models\CashierShift;
use App\Models\PaymentStatusLog;
use App\Models\Product;
use App\Models\Transaction;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class QrisPaymentService
{
    private const TERMINAL_STATUSES = ['paid', 'expired', 'cancelled'];

    public function transition(
        Transaction $transaction,
        string $toStatus,
        string $source,
        ?string $note = null,
    ): Transaction {
        if (! in_array($toStatus, self::TERMINAL_STATUSES, true)) {
            throw new RuntimeException('Status pembayaran tujuan tidak valid.');
        }
        if (! in_array($source, ['webhook', 'cashier', 'system'], true)) {
            throw new RuntimeException('Sumber perubahan status tidak valid.');
        }

        return DB::transaction(function () use ($transaction, $toStatus, $source, $note) {
            $locked = Transaction::query()->lockForUpdate()->findOrFail($transaction->id);
            $fromStatus = $locked->payment_status;

            if ($fromStatus !== 'pending') {
                return $locked;
            }

            if ($toStatus === 'paid') {
                $this->completePaidTransaction($locked);
            } else {
                $locked->status = 'cancelled';
            }

            $locked->payment_status = $toStatus;
            $locked->save();

            PaymentStatusLog::create([
                'transaction_id' => $locked->id,
                'from_status' => $fromStatus,
                'to_status' => $toStatus,
                'source' => $source,
                'note' => $note,
                'created_at' => now(),
            ]);

            AuditService::log(
                'payment.status_changed',
                "Pembayaran {$locked->invoice_number}: {$fromStatus} -> {$toStatus} ({$source})",
                $locked,
                ['payment_status' => $fromStatus],
                ['payment_status' => $toStatus, 'source' => $source],
                $source === 'cashier' ? Auth::id() : null,
            );

            return $locked;
        });
    }

    private function completePaidTransaction(Transaction $transaction): void
    {
        $shift = CashierShift::query()->lockForUpdate()->findOrFail($transaction->shift_id);

        foreach ($transaction->items as $item) {
            $product = Product::query()->lockForUpdate()->findOrFail($item->product_id);
            if ($product->stock < $item->qty) {
                throw new RuntimeException("Stok {$product->name} tidak cukup untuk menyelesaikan pembayaran QRIS.");
            }

            StockService::recordMovement(
                $product,
                'sale',
                $product->stock - $item->qty,
                $transaction,
                "Penjualan POS {$transaction->invoice_number}",
                $transaction->cashier_id,
            );
        }

        $transaction->status = 'completed';
        $transaction->paid_amount = $transaction->total_amount;
        $transaction->change_amount = 0;
        $transaction->paid_at = now();
        $shift->total_qris_sales += $transaction->total_amount;
        $shift->total_transactions += 1;
        $shift->save();
    }
}
