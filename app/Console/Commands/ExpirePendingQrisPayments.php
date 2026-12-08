<?php

namespace App\Console\Commands;

use App\Models\Transaction;
use App\Services\QrisPaymentService;
use Illuminate\Console\Command;

class ExpirePendingQrisPayments extends Command
{
    protected $signature = 'payments:qris-expire';

    protected $description = 'Mark expired pending QRIS payments as expired.';

    public function handle(QrisPaymentService $payments): int
    {
        Transaction::query()
            ->where('payment_method', 'qris')
            ->where('payment_status', 'pending')
            ->whereNotNull('qris_expires_at')
            ->where('qris_expires_at', '<=', now())
            ->orderBy('id')
            ->chunkById(100, function ($transactions) use ($payments) {
                foreach ($transactions as $transaction) {
                    $payments->transition($transaction, 'expired', 'system', 'Batas waktu pembayaran QRIS terlewati.');
                }
            });

        return self::SUCCESS;
    }
}
