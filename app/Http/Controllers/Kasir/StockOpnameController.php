<?php

namespace App\Http\Controllers\Kasir;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\StockAdjustmentRequest;
use App\Services\AuditService;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class StockOpnameController extends Controller
{
    public function index(): View
    {
        $products = Product::where('is_active', true)->orderBy('name')->get();
        $requests = StockAdjustmentRequest::with(['product', 'requester', 'reviewer'])
            ->latest()
            ->get();

        return view('kasir.opname.index', compact('products', 'requests'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'physical_stock' => ['required', 'integer', 'min:0'],
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        $product = Product::findOrFail($validated['product_id']);
        $physicalStock = (int) $validated['physical_stock'];
        $reason = trim($validated['reason']);

        DB::transaction(function () use ($product, $physicalStock, $reason) {
            $product = Product::lockForUpdate()->findOrFail($product->id);
            $systemStock = $product->stock;
            $difference = $physicalStock - $systemStock;

            $opname = StockAdjustmentRequest::create([
                'product_id' => $product->id,
                'system_stock' => $systemStock,
                'physical_stock' => $physicalStock,
                'difference' => $difference,
                'reason' => $reason,
                'status' => 'approved',
                'requested_by' => Auth::id(),
                'reviewed_by' => Auth::id(),
                'reviewed_at' => now(),
                'catatan' => 'Penyesuaian langsung oleh Kasir',
            ]);

            StockService::recordMovement(
                $product,
                'opname',
                $physicalStock,
                $opname,
                "Stock opname: {$reason}"
            );

            AuditService::log(
                'stock_opname.applied',
                "Stock opname {$product->name}: {$systemStock} -> {$physicalStock} (selisih {$difference})",
                $opname,
                ['stock' => $systemStock],
                ['stock' => $physicalStock, 'difference' => $difference, 'reason' => $reason]
            );
        });

        return back()->with('success', "Stock opname {$product->name} berhasil diterapkan dan tercatat di stock ledger.");
    }
}
