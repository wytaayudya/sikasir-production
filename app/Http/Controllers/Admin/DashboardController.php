<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\Transaction;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $todaySales = Transaction::where('status', 'completed')
            ->where('payment_status', 'paid')
            ->whereDate('paid_at', today())
            ->sum('total_amount');

        $todayTransactions = Transaction::where('status', 'completed')
            ->where('payment_status', 'paid')
            ->whereDate('paid_at', today())
            ->count();

        $pendingQris = Transaction::where('payment_method', 'qris')
            ->where('payment_status', 'pending')
            ->count();
        $paidQrisToday = Transaction::where('payment_method', 'qris')
            ->where('payment_status', 'paid')
            ->whereDate('paid_at', today())
            ->count();
        $expiredQris = Transaction::where('payment_method', 'qris')
            ->where('payment_status', 'expired')
            ->count();

        $lowStockProducts = Product::where('is_active', true)
            ->whereColumn('stock', '<=', 'min_stock')
            ->orderBy('stock')
            ->get();

        $pendingPos = PurchaseOrder::with(['distributor', 'items'])
            ->where('status', 'pending')
            ->latest()
            ->get();

        $auditLogs = AuditLog::with('user')
            ->latest('created_at')
            ->limit(20)
            ->get();

        return view('admin.dashboard', compact(
            'todaySales',
            'todayTransactions',
            'pendingQris',
            'paidQrisToday',
            'expiredQris',
            'lowStockProducts',
            'pendingPos',
            'auditLogs'
        ));
    }
}
