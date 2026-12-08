<?php

namespace App\Http\Controllers\Kasir;

use App\Http\Controllers\Controller;
use App\Models\CashierShift;
use App\Models\StockLedger;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $from = $request->query('from', now()->startOfMonth()->toDateString());
        $to = $request->query('to', now()->toDateString());
        $paymentMethod = $request->query('payment_method', '');

        $transactions = Transaction::with(['cashier', 'items'])
            ->where('status', 'completed')
            ->whereDate('paid_at', '>=', $from)
            ->whereDate('paid_at', '<=', $to)
            ->when($paymentMethod !== '', fn ($q) => $q->where('payment_method', $paymentMethod))
            ->latest('paid_at')
            ->get();

        $totalRevenue = $transactions->sum('total_amount');
        $totalTunai = $transactions->where('payment_method', 'tunai')->sum('total_amount');
        $totalQris = $transactions->where('payment_method', 'qris')->sum('total_amount');

        $totalCost = $transactions->sum(function ($trx) {
            return $trx->items->sum(fn ($item) => $item->buy_price * $item->qty);
        });
        $grossProfit = $totalRevenue - $totalCost;

        $stockLedgers = StockLedger::with(['product', 'user'])
            ->latest()
            ->limit(25)
            ->get();

        $shifts = CashierShift::with('cashier')
            ->where('status', 'closed')
            ->latest('closed_at')
            ->limit(15)
            ->get();

        return view('kasir.reports.index', compact(
            'from',
            'to',
            'paymentMethod',
            'transactions',
            'totalRevenue',
            'totalTunai',
            'totalQris',
            'grossProfit',
            'stockLedgers',
            'shifts'
        ));
    }
}
