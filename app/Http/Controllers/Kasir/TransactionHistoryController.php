<?php

namespace App\Http\Controllers\Kasir;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TransactionHistoryController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'status' => ['nullable', 'in:pending,paid,expired,cancelled'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $transactions = Transaction::query()
            ->where('cashier_id', $request->user()->id)
            ->whereNotNull('payment_method')
            ->withCount('items')
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('payment_status', $status))
            ->when($filters['from'] ?? null, fn ($query, $from) => $query->whereDate('created_at', '>=', $from))
            ->when($filters['to'] ?? null, fn ($query, $to) => $query->whereDate('created_at', '<=', $to))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('kasir.transactions.index', compact('transactions', 'filters'));
    }

    public function qris(Transaction $transaction): View
    {
        abort_unless($transaction->cashier_id === auth()->id(), 403);
        abort_unless($transaction->payment_method === 'qris', 404);

        return view('kasir.transactions.qris', compact('transaction'));
    }
}
