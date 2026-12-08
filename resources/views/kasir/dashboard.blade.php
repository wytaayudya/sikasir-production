@extends('layouts.app')

@section('title', 'Dashboard Admin Toko')
@section('heading', 'Dashboard Admin Toko')

@section('content')
<div class="space-y-6">
    <!-- Banner Ringkas Atas -->
    <div class="sk-banner-dark rounded-2xl p-5 text-white flex flex-wrap items-center justify-between gap-4">
        <div>
            <span class="sk-badge-amber px-2.5 py-0.5 text-[10px] uppercase tracking-wider mb-2">Ringkasan Operasional</span>
            <h2 class="text-xl font-extrabold tracking-tight">Panel Kendali Admin Toko</h2>
            <p class="text-xs text-slate-300 mt-0.5">Pantau omzet harian, stok menipis, penerimaan barang, dan jejak perubahan produk.</p>
        </div>
        <a href="{{ route('products.index') }}" class="sk-btn-primary px-4 py-2 text-xs">Kelola Produk</a>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="sk-stat-card">
            <div class="text-xs font-bold text-[#475569]">Omzet Hari Ini</div>
            <div class="text-2xl font-extrabold text-[#1E2433] sk-num mt-1">Rp {{ number_format($todaySales, 0, ',', '.') }}</div>
        </div>
        <div class="sk-stat-card">
            <div class="text-xs font-bold text-[#475569]">Transaksi Hari Ini</div>
            <div class="text-2xl font-extrabold text-[#1E2433] sk-num mt-1">{{ $todayTransactions }}</div>
        </div>
        <div class="sk-stat-card">
            <div class="text-xs font-bold text-[#475569]">PO Supply Aktif</div>
            <div class="text-2xl font-extrabold text-[#D97706] sk-num mt-1">{{ $pendingPos->count() }}</div>
        </div>
        <div class="sk-stat-card">
            <div class="text-xs font-bold text-[#475569]">Produk Stok Menipis</div>
            <div class="text-2xl font-extrabold text-rose-700 sk-num mt-1">{{ $lowStockProducts->count() }}</div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="sk-card p-5 space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-extrabold text-[#1E2433]">Ringkasan Pengadaan Barang</h2>
                <a href="{{ route('receiving.index') }}" class="text-xs font-bold text-[#1E2433] underline decoration-[#F59E0B] decoration-2 hover:text-[#475569]">Kelola PO</a>
            </div>
            @forelse($pendingPos as $po)
                <div class="p-3.5 rounded-xl border border-[#E2E8F0] bg-[#F8FAFC] flex items-center justify-between gap-2 text-xs shadow-sm">
                    <div>
                        <div class="font-bold font-mono text-[#1E2433]">{{ $po->po_number }}</div>
                        <div class="text-[#475569] sk-num mt-0.5">{{ $po->items->sum('qty_ordered') }} unit · Rp {{ number_format($po->total_amount, 0, ',', '.') }}</div>
                    </div>
                    <span class="px-2.5 py-0.5 text-[11px] {{ $po->status === 'approved' ? 'rounded-full bg-emerald-100 border border-emerald-300 text-emerald-900 font-bold' : 'sk-badge-amber' }}">
                        {{ $po->status === 'approved' ? 'SIAP DITERIMA' : 'MENUNGGU' }}
                    </span>
                </div>
            @empty
                <p class="text-sm text-[#475569] py-4 text-center">Belum ada PO pengadaan aktif.</p>
            @endforelse
        </div>

        <div class="sk-card p-5 space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-extrabold text-[#1E2433]">Perubahan Terbaru (Produk)</h2>
                <a href="{{ route('audit-logs.index') }}" class="text-xs font-bold text-[#1E2433] underline decoration-[#F59E0B] decoration-2 hover:text-[#475569]">Audit Log</a>
            </div>
            @forelse($recentProductChanges as $log)
                <div class="py-2.5 border-b border-[#E2E8F0] last:border-0 text-xs">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-bold text-[#1E2433]">{{ $log->description }}</span>
                        <span class="text-[#475569] sk-num shrink-0">{{ $log->created_at?->format('d/m H:i') }}</span>
                    </div>
                    <div class="text-[#475569] mt-0.5">Oleh: {{ $log->user?->name ?? 'Sistem' }} · <span class="font-mono">{{ $log->action }}</span></div>
                </div>
            @empty
                <p class="text-sm text-[#475569] py-4 text-center">Belum ada perubahan produk yang tercatat.</p>
            @endforelse
        </div>
    </div>

    <div class="sk-card p-5">
        <h2 class="text-base font-extrabold text-[#1E2433] mb-3">Produk Stok Menipis</h2>
        @if($lowStockProducts->isEmpty())
            <p class="text-sm text-[#475569]">Semua stok produk aman.</p>
        @else
            <ul class="divide-y divide-[#E2E8F0] text-sm">
                @foreach($lowStockProducts as $low)
                    <li class="py-2.5 flex justify-between">
                        <span class="font-semibold text-[#1E2433]">{{ $low->name }}</span>
                        <span class="font-extrabold text-rose-700 sk-num">Stok: {{ $low->stock }} (Min: {{ $low->min_stock }})</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</div>
@endsection
