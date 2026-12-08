<?php

namespace App\Http\Controllers\Kasir;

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

        $lowStockProducts = Product::where('is_active', true)
            ->whereColumn('stock', '<=', 'min_stock')
            ->orderBy('stock')
            ->get();

        $pendingPos = PurchaseOrder::with(['distributor', 'items.product'])
            ->whereIn('status', ['pending', 'approved'])
            ->latest()
            ->get();

        $recentProductChanges = AuditLog::with('user')
            ->where(function ($q) {
                $q->where('auditable_type', Product::class)
                    ->orWhere('action', 'like', 'product.%');
            })
            ->latest('created_at')
            ->limit(10)
            ->get();

        return view('kasir.dashboard', compact(
            'todaySales',
            'todayTransactions',
            'lowStockProducts',
            'pendingPos',
            'recentProductChanges'
        ));
    }
}
