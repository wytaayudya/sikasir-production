<?php

namespace App\Http\Controllers\Kasir;

use App\Http\Controllers\Controller;
use App\Models\Distributor;
use App\Models\Product;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DistributorController extends Controller
{
    public function index(): View
    {
        $distributors = Distributor::with(['products' => function ($query) {
            $query->with('category')->orderBy('name');
        }])
            ->withCount(['products', 'purchaseOrders'])
            ->orderBy('name')
            ->get();

        $lowStockProducts = Product::with('distributor')
            ->where('is_active', true)
            ->whereColumn('stock', '<=', 'min_stock')
            ->orderBy('stock')
            ->orderBy('name')
            ->get();

        return view('kasir.distributors.index', compact('distributors', 'lowStockProducts'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:500'],
        ]);

        $distributor = Distributor::create($validated + ['is_active' => true]);

        AuditService::log('distributor.created', "Distributor baru: {$distributor->name}", $distributor, null, $validated);

        return back()->with('success', "Distributor {$distributor->name} berhasil ditambahkan.");
    }

    public function update(Request $request, Distributor $distributor): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $old = $distributor->only(['name', 'phone', 'email', 'address', 'is_active']);
        $distributor->update([
            'name' => $validated['name'],
            'phone' => $validated['phone'] ?? null,
            'email' => $validated['email'] ?? null,
            'address' => $validated['address'] ?? null,
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : $distributor->is_active,
        ]);

        AuditService::log('distributor.updated', "Distributor {$distributor->name} diperbarui", $distributor, $old, $distributor->only(['name', 'phone', 'email', 'address', 'is_active']));

        return back()->with('success', "Distributor {$distributor->name} berhasil diperbarui.");
    }

    public function toggleActive(Distributor $distributor): RedirectResponse
    {
        $oldStatus = $distributor->is_active;
        $newStatus = ! $oldStatus;

        $distributor->update(['is_active' => $newStatus]);

        AuditService::log(
            $newStatus ? 'distributor.activated' : 'distributor.deactivated',
            ($newStatus ? 'Mengaktifkan' : 'Menonaktifkan')." distributor {$distributor->name}",
            $distributor,
            ['is_active' => $oldStatus],
            ['is_active' => $newStatus]
        );

        return back()->with('success', "Distributor {$distributor->name} berhasil ".($newStatus ? 'diaktifkan' : 'dinonaktifkan').'.');
    }

    public function destroy(Distributor $distributor): RedirectResponse
    {
        if ($lockReason = $distributor->deletionLockReason()) {
            return back()->with('error', "Distributor {$distributor->name} tidak dapat dihapus ({$lockReason}). Gunakan tombol Nonaktifkan agar relasi data tetap aman.");
        }

        $name = $distributor->name;
        $distributor->delete();

        AuditService::log('distributor.deleted', "Distributor dihapus: {$name}");

        return back()->with('success', "Distributor {$name} berhasil dihapus.");
    }
}
