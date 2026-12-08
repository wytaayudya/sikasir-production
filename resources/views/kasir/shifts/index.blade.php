@extends('layouts.app')

@section('title', 'Tutup Kasir')
@section('heading', 'Shift & Tutup Kasir')

@section('content')
<div class="space-y-6">
    @if($activeShift)
        <div class="sk-card p-6 space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-extrabold text-[#1E2433]">Shift Kasir Aktif</h2>
                    <p class="text-xs text-[#475569] sk-num">Mulai {{ $activeShift->opened_at->format('d/m/Y H:i') }} · {{ $activeShift->total_transactions }} transaksi tercatat</p>
                </div>
                <span class="sk-badge-amber px-3 py-1 text-xs">Aktif</span>
            </div>

            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 text-sm">
                <div class="sk-stat-card">
                    <div class="text-xs font-bold text-[#475569]">Modal Awal</div>
                    <div class="text-lg font-extrabold text-[#1E2433] sk-num mt-1">Rp {{ number_format($activeShift->opening_cash, 0, ',', '.') }}</div>
                </div>
                <div class="sk-stat-card">
                    <div class="text-xs font-bold text-[#475569]">Penjualan Tunai</div>
                    <div class="text-lg font-extrabold text-[#1E2433] sk-num mt-1">Rp {{ number_format($activeShift->total_cash_sales, 0, ',', '.') }}</div>
                </div>
                <div class="sk-stat-card">
                    <div class="text-xs font-bold text-[#475569]">Penjualan QRIS</div>
                    <div class="text-lg font-extrabold text-[#1E2433] sk-num mt-1">Rp {{ number_format($activeShift->total_qris_sales, 0, ',', '.') }}</div>
                </div>
                <div class="sk-banner-dark p-4 rounded-2xl text-white">
                    <div class="text-xs font-bold text-[#FCD34D]">Total Kas Akhir</div>
                    <div class="text-lg font-extrabold sk-num mt-1">Rp {{ number_format($activeShift->opening_cash + $activeShift->total_cash_sales, 0, ',', '.') }}</div>
                </div>
            </div>

            <form method="POST" action="{{ route('shifts.close') }}" class="grid grid-cols-1 md:grid-cols-12 gap-3 text-sm pt-3 border-t border-[#E2E8F0]">
                @csrf
                <div class="md:col-span-9">
                    <label class="sk-label">Catatan Tutup Shift (opsional)</label>
                    <input type="text" name="notes" placeholder="Contoh: Shift selesai lancar, semua transaksi tercatat..."
                           class="sk-input px-3.5 py-2.5 text-sm">
                </div>
                <div class="md:col-span-3 flex items-end">
                    <button type="submit" class="sk-btn-primary w-full py-2.5 px-4 text-sm">
                        Proses Tutup Kasir
                    </button>
                </div>
            </form>
        </div>
    @else
        <div class="sk-card p-6">
            <h2 class="text-base font-extrabold text-[#1E2433] mb-1">Buka Shift Kasir</h2>
            <p class="text-xs text-[#475569] mb-4">Masukkan modal uang awal di laci kasir sebelum memulai shift.</p>
            <form method="POST" action="{{ route('shifts.open') }}" class="flex flex-wrap gap-3 items-end text-sm">
                @csrf
                <div>
                    <label class="sk-label">Modal Kas Awal (Rp)</label>
                    <input type="number" name="opening_cash" value="200000" min="0" required
                           class="sk-input !w-52 px-3.5 py-2 text-sm font-bold">
                </div>
                <button type="submit" class="sk-btn-primary px-5 py-2 text-sm">
                    Buka Shift
                </button>
            </form>
        </div>
    @endif

    <div class="sk-card overflow-hidden">
        <div class="px-5 py-4 border-b border-[#E2E8F0]">
            <h2 class="text-base font-extrabold text-[#1E2433]">Riwayat Tutup Kasir</h2>
        </div>
        <div class="sk-table-wrap">
            <table class="sk-table">
                <thead class="sk-thead">
                <tr>
                    <th class="py-3 px-4">Waktu Tutup</th>
                    <th class="py-3 px-4">Transaksi</th>
                    <th class="py-3 px-4 text-right">Modal Awal</th>
                    <th class="py-3 px-4 text-right">Penjualan Tunai / QRIS</th>
                    <th class="py-3 px-4 text-right">Total Kas Akhir</th>
                    <th class="py-3 px-4">Catatan</th>
                </tr>
                </thead>
                <tbody class="sk-tbody">
                @forelse($closedShifts as $shift)
                    <tr>
                        <td class="py-3 px-4 text-xs text-[#1E2433] font-semibold sk-num">{{ $shift->closed_at?->format('d/m/Y H:i') }}</td>
                        <td class="py-3 px-4 text-xs text-[#475569] sk-num">{{ $shift->total_transactions }} trx</td>
                        <td class="py-3 px-4 text-xs text-right text-[#475569] sk-num">Rp {{ number_format($shift->opening_cash, 0, ',', '.') }}</td>
                        <td class="py-3 px-4 text-xs text-right sk-num">
                            <div class="text-[#1E2433] font-medium">Tunai: Rp {{ number_format($shift->total_cash_sales, 0, ',', '.') }}</div>
                            <div class="text-[#475569]">QRIS: Rp {{ number_format($shift->total_qris_sales, 0, ',', '.') }}</div>
                        </td>
                        <td class="py-3 px-4 text-sm text-right font-extrabold text-[#1E2433] sk-num">
                            Rp {{ number_format($shift->expected_cash, 0, ',', '.') }}
                        </td>
                        <td class="py-3 px-4 text-xs text-[#475569]">{{ $shift->notes ?: '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-8 text-center text-sm text-[#475569]">Belum ada riwayat tutup kasir.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
