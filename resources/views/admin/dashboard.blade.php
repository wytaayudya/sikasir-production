@extends('layouts.app')

@section('title', 'Dashboard Admin & Laporan')
@section('heading', 'Dashboard Admin & Laporan')

@section('content')
<div class="space-y-6">
    <!-- Banner Ringkas -->
    <div class="sk-banner-dark rounded-2xl p-5 text-white flex flex-wrap items-center justify-between gap-4">
        <div>
            <span class="sk-badge-amber px-2.5 py-0.5 text-[10px] uppercase tracking-wider mb-2">Portal Admin &amp; Laporan</span>
            <h2 class="text-xl font-extrabold tracking-tight">Ringkasan Operasional &amp; Audit Sistem</h2>
            <p class="text-xs text-slate-300 mt-0.5">Data ringkasan omzet hari ini, jumlah transaksi, stok menipis, PO pending, dan jejak audit terbaru.</p>
        </div>
    </div>

    <!-- 4 Kartu Metrik Utama -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="sk-stat-card">
            <div class="text-xs font-bold text-[#475569]">Omzet Hari Ini</div>
            <div class="text-2xl font-extrabold text-[#1E2433] sk-num mt-1">Rp {{ number_format($todaySales, 0, ',', '.') }}</div>
        </div>
        <div class="sk-stat-card">
            <div class="text-xs font-bold text-[#475569]">Jumlah Transaksi</div>
            <div class="text-2xl font-extrabold text-[#1E2433] sk-num mt-1">{{ $todayTransactions }}</div>
        </div>
        <div class="sk-stat-card">
            <div class="text-xs font-bold text-[#475569]">Stok Menipis</div>
            <div class="text-2xl font-extrabold text-rose-700 sk-num mt-1">{{ $lowStockProducts->count() }}</div>
        </div>
        <div class="sk-stat-card">
            <div class="text-xs font-bold text-[#475569]">PO Pending</div>
            <div class="text-2xl font-extrabold text-[#D97706] sk-num mt-1">{{ $pendingPos->count() }}</div>
        </div>
        <a href="{{ route('admin.payments.index') }}" class="sk-stat-card hover:border-[#F59E0B]">
            <div class="text-xs font-bold text-[#475569]">QRIS Menunggu</div>
            <div class="text-2xl font-extrabold text-amber-700 sk-num mt-1">{{ $pendingQris }}</div>
        </a>
        <a href="{{ route('admin.payments.index') }}" class="sk-stat-card hover:border-[#F59E0B]">
            <div class="text-xs font-bold text-[#475569]">QRIS Lunas Hari Ini</div>
            <div class="text-2xl font-extrabold text-emerald-700 sk-num mt-1">{{ $paidQrisToday }}</div>
        </a>
        <a href="{{ route('admin.payments.index') }}" class="sk-stat-card hover:border-[#F59E0B]">
            <div class="text-xs font-bold text-[#475569]">QRIS Kedaluwarsa</div>
            <div class="text-2xl font-extrabold text-slate-700 sk-num mt-1">{{ $expiredQris }}</div>
        </a>
    </div>

    <!-- Ringkasan Stok Menipis & PO Pending -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="sk-card p-5 space-y-3">
            <h3 class="text-base font-extrabold text-[#1E2433]">Produk Stok Menipis</h3>
            @if($lowStockProducts->isEmpty())
                <p class="text-sm text-[#475569]">Semua stok produk aman.</p>
            @else
                <ul class="divide-y divide-[#E2E8F0] text-sm">
                    @foreach($lowStockProducts as $low)
                        <li class="py-2.5 flex justify-between items-center gap-2">
                            <span class="font-semibold text-[#1E2433]">{{ $low->name }}</span>
                            <span class="font-extrabold text-rose-700 sk-num text-xs">
                                Stok: {{ $low->stock }} / Min: {{ $low->min_stock }}
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        <div class="sk-card p-5 space-y-3">
            <h3 class="text-base font-extrabold text-[#1E2433]">PO Pending</h3>
            @if($pendingPos->isEmpty())
                <p class="text-sm text-[#475569]">Tidak ada PO yang menunggu.</p>
            @else
                <div class="space-y-2.5">
                    @foreach($pendingPos as $po)
                        <div class="p-3 rounded-xl border border-[#E2E8F0] bg-[#F8FAFC] flex items-center justify-between gap-2 text-xs">
                            <div>
                                <div class="font-bold font-mono text-[#1E2433]">{{ $po->po_number }}</div>
                                <div class="text-[#475569] sk-num mt-0.5">
                                    {{ $po->distributor->name }} · {{ $po->items->sum('qty_ordered') }} unit · Rp {{ number_format($po->total_amount, 0, ',', '.') }}
                                </div>
                            </div>
                            <span class="sk-badge-amber px-2.5 py-0.5 text-[11px]">PENDING</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    <!-- Tabel Audit Log Terbaru -->
    <div class="sk-card overflow-hidden">
        <div class="px-5 py-4 border-b border-[#E2E8F0]">
            <h3 class="text-base font-extrabold text-[#1E2433]">Audit Log Terbaru</h3>
        </div>
        <div class="sk-table-wrap">
            <table class="sk-table">
                <thead class="sk-thead">
                <tr>
                    <th class="py-3 px-4">Waktu</th>
                    <th class="py-3 px-4">Aktor</th>
                    <th class="py-3 px-4">Aksi</th>
                    <th class="py-3 px-4">Deskripsi</th>
                </tr>
                </thead>
                <tbody class="sk-tbody text-xs">
                @forelse($auditLogs as $log)
                    <tr>
                        <td class="py-3 px-4 whitespace-nowrap text-[#475569] sk-num">{{ $log->created_at?->format('d/m/Y H:i:s') }}</td>
                        <td class="py-3 px-4 font-bold text-[#1E2433]">{{ $log->user?->name ?? 'Sistem' }}</td>
                        <td class="py-3 px-4 font-mono font-bold text-[#475569]">{{ $log->action }}</td>
                        <td class="py-3 px-4 text-[#1E2433]">{{ $log->description }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="py-8 text-center text-sm text-[#475569]">Belum ada catatan audit log.</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
