<?php

namespace App\Http\Controllers\Kasir;

use App\Http\Controllers\Controller;
use App\Models\CashierShift;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ShiftController extends Controller
{
    public function index(): View
    {
        $activeShift = CashierShift::where('cashier_id', Auth::id())
            ->where('status', 'open')
            ->latest('opened_at')
            ->first();

        $closedShifts = CashierShift::where('cashier_id', Auth::id())
            ->where('status', 'closed')
            ->latest('closed_at')
            ->limit(15)
            ->get();

        return view('kasir.shifts.index', compact('activeShift', 'closedShifts'));
    }

    public function open(Request $request): RedirectResponse
    {
        $existing = CashierShift::where('cashier_id', Auth::id())->where('status', 'open')->first();
        if ($existing) {
            return back()->with('error', 'Shift kasir masih aktif.');
        }

        $validated = $request->validate([
            'opening_cash' => ['required', 'integer', 'min:0'],
        ]);

        $shift = CashierShift::create([
            'cashier_id' => Auth::id(),
            'opened_at' => now(),
            'opening_cash' => (int) $validated['opening_cash'],
            'expected_cash' => (int) $validated['opening_cash'],
            'status' => 'open',
        ]);

        AuditService::log('shift.opened', 'Kasir membuka shift baru', $shift, null, ['opening_cash' => $shift->opening_cash]);

        if ($request->input('redirect_to') === 'pos') {
            return redirect()->route('pos.index')->with('success', 'Shift kasir berhasil dibuka. POS siap digunakan.');
        }

        return back()->with('success', 'Shift kasir berhasil dibuka.');
    }

    public function close(Request $request): RedirectResponse
    {
        $shift = CashierShift::where('cashier_id', Auth::id())
            ->where('status', 'open')
            ->latest('opened_at')
            ->first();

        if (! $shift) {
            return back()->with('error', 'Tidak ada shift aktif untuk ditutup.');
        }

        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $expectedCash = $shift->opening_cash + $shift->total_cash_sales;

        $shift->update([
            'closed_at' => now(),
            'expected_cash' => $expectedCash,
            'actual_cash' => $expectedCash,
            'cash_difference' => 0,
            'notes' => $validated['notes'] ?? null,
            'status' => 'closed',
        ]);

        session()->forget(['pos_cart', 'pos_hold_id']);

        AuditService::log(
            'shift.closed',
            'Tutup kasir selesai. Total kas akhir: Rp '.number_format($expectedCash, 0, ',', '.'),
            $shift,
            null,
            [
                'total_cash_sales' => $shift->total_cash_sales,
                'total_qris_sales' => $shift->total_qris_sales,
                'total_transactions' => $shift->total_transactions,
                'expected_cash' => $expectedCash,
            ]
        );

        return back()->with('success', 'Tutup kasir berhasil disimpan.');
    }
}
