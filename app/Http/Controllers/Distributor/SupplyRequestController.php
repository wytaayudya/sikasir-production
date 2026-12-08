<?php

namespace App\Http\Controllers\Distributor;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class SupplyRequestController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();

        $poQuery = PurchaseOrder::with(['distributor', 'creator', 'items.product'])
            ->when($user->distributor_id, fn ($q) => $q->where('distributor_id', $user->distributor_id))
            ->latest();

        $purchaseOrders = $poQuery->get();

        $pendingCount = $purchaseOrders->where('status', 'pending')->count();
        $approvedCount = $purchaseOrders->where('status', 'approved')->count();
        $receivedCount = $purchaseOrders->where('status', 'received')->count();
        $totalUnitsNeeded = $purchaseOrders->where('status', 'pending')->sum(function ($po) {
            return $po->items->sum('qty_ordered');
        });

        $suppliedProducts = Product::with('category')
            ->where('is_active', true)
            ->when($user->distributor_id, fn ($q) => $q->where('distributor_id', $user->distributor_id))
            ->orderByRaw('CASE WHEN stock <= min_stock THEN 0 ELSE 1 END')
            ->orderBy('stock')
            ->get();

        return view('distributor.dashboard', compact(
            'purchaseOrders',
            'pendingCount',
            'approvedCount',
            'receivedCount',
            'totalUnitsNeeded',
            'suppliedProducts'
        ));
    }

    public function approve(Request $request, PurchaseOrder $purchaseOrder): RedirectResponse
    {
        $this->authorizeDistributorPo($purchaseOrder);

        if ($purchaseOrder->status !== 'pending') {
            return back()->with('error', 'Permintaan supply ini sudah diproses sebelumnya.');
        }

        $validated = $request->validate([
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);

        $purchaseOrder->update([
            'status' => 'approved',
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
            'review_note' => $validated['catatan'] ?? 'Siap dikirim oleh distributor',
        ]);

        AuditService::log(
            'po.approved_by_distributor',
            "Distributor menyetujui permintaan supply {$purchaseOrder->po_number}",
            $purchaseOrder,
            ['status' => 'pending'],
            ['status' => 'approved', 'catatan' => $validated['catatan'] ?? null]
        );

        return back()->with('success', "Permintaan supply {$purchaseOrder->po_number} disetujui dan siap dikirim ke toko.");
    }

    public function reject(Request $request, PurchaseOrder $purchaseOrder): RedirectResponse
    {
        $this->authorizeDistributorPo($purchaseOrder);

        if ($purchaseOrder->status !== 'pending') {
            return back()->with('error', 'Permintaan supply ini sudah diproses sebelumnya.');
        }

        $validated = $request->validate([
            'catatan' => ['required', 'string', 'max:500'],
        ]);

        $purchaseOrder->update([
            'status' => 'rejected',
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
            'review_note' => $validated['catatan'],
        ]);

        AuditService::log(
            'po.rejected_by_distributor',
            "Distributor menolak permintaan supply {$purchaseOrder->po_number}",
            $purchaseOrder,
            ['status' => 'pending'],
            ['status' => 'rejected', 'catatan' => $validated['catatan']]
        );

        return back()->with('success', "Permintaan supply {$purchaseOrder->po_number} ditolak.");
    }

    private function authorizeDistributorPo(PurchaseOrder $purchaseOrder): void
    {
        $user = Auth::user();
        if ($user->distributor_id && $purchaseOrder->distributor_id !== $user->distributor_id) {
            abort(403, 'Anda tidak memiliki akses ke permintaan supply distributor lain.');
        }
    }
}
