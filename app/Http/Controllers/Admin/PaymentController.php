<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function index(): View
    {
        $transactions = Transaction::query()
            ->where('payment_method', 'qris')
            ->with('cashier')
            ->latest()
            ->paginate(25);

        return view('admin.payments.index', compact('transactions'));
    }

    public function show(Transaction $transaction): View
    {
        $transaction->load(['cashier', 'items', 'paymentStatusLogs' => fn ($query) => $query->orderBy('created_at')]);

        return view('admin.payments.show', compact('transaction'));
    }
}
