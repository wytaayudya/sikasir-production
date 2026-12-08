@extends('layouts.app')

@section('title', 'Permintaan Supply Distributor')
@section('heading', 'Portal Distributor — Permintaan Supply Barang')

@section('content')
<div class="space-y-6">
    <!-- Banner Portal Distributor -->
    <div class="sk-banner-dark rounded-2xl p-5 text-white flex flex-wrap items-center justify-between gap-4">
        <div>
            <span class="sk-badge-amber px-2.5 py-0.5 text-[10px] uppercase tracking-wider mb-2">Mitra Pemasok</span>
            <h2 class="text-xl font-extrabold tracking-tight">Monitoring Permintaan Pasokan Barang</h2>
            <p class="text-xs text-slate-300 mt-0.5">Lihat jumlah unit yang perlu dipasok ke toko dan konfirmasi kesiapan pengiriman.</p>
        </div>
        <div class="px-4 py-2.5 rounded-xl bg-white/10 border border-white/15 text-right">
            <div class="text-[11px] text-[#FCD34D] font-bold uppercase">Unit Perlu Dipasok</div>
            <div class="text-xl font-extrabold sk-num">{{ number_format($totalUnitsNeeded, 0, ',', '.') }} unit</div>
        </div>
    </div>

    <!-- Ringkasan Supply -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="sk-stat-card">
            <div class="text-xs font-bold text-[#475569]">Permintaan Menunggu</div>
            <div class="text-2xl font-extrabold text-[#D97706] sk-num mt-1">{{ $pendingCount }} PO</div>
        </div>
        <div class="sk-stat-card">
            <div class="text-xs font-bold text-[#475569]">Total Unit Perlu Dipasok</div>
            <div class="text-2xl font-extrabold text-[#1E2433] sk-num mt-1">{{ number_format($totalUnitsNeeded, 0, ',', '.') }} unit</div>
        </div>
        <div class="sk-stat-card">
            <div class="text-xs font-bold text-[#475569]">Siap / Sedang Dikirim</div>
            <div class="text-2xl font-extrabold text-[#1E2433] sk-num mt-1">{{ $approvedCount }} PO</div>
        </div>
        <div class="sk-stat-card">
            <div class="text-xs font-bold text-[#475569]">Sudah Diterima Toko</div>
            <div class="text-2xl font-extrabold text-emerald-800 sk-num mt-1">{{ $receivedCount }} PO</div>
        </div>
    </div>

    <!-- Daftar Permintaan Supply / PO -->
    <div class="sk-card p-5 space-y-4">
        <div>
            <h2 class="text-base font-extrabold text-[#1E2433]">Daftar Permintaan Barang (Purchase Order)</h2>
            <p class="text-xs text-[#475569]">Periksa rincian barang, lalu klik setujui apabila stok siap dikirim.</p>
        </div>

        @forelse($purchaseOrders as $po)
            <div class="border border-[#CBD5E1] rounded-xl p-4 space-y-3 bg-[#F8FAFC] shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <span class="font-extrabold font-mono text-[#1E2433]">{{ $po->po_number }}</span>
                        <span class="text-xs text-[#475569] sk-num ml-2 font-medium">
                            {{ $po->distributor->name }} · Diajukan {{ $po->created_at->format('d/m/Y H:i') }} oleh {{ $po->creator->name }}
                        </span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="text-xs font-bold text-[#1E2433] sk-num">
                            Total {{ $po->items->sum('qty_ordered') }} unit · Rp {{ number_format($po->total_amount, 0, ',', '.') }}
                        </span>
                        <span class="px-2.5 py-0.5 text-xs
                            @if($po->status === 'pending') sk-badge-amber
                            @elseif($po->status === 'approved') sk-badge-dark
                            @elseif($po->status === 'received') rounded-full bg-emerald-100 border border-emerald-300 text-emerald-900 font-bold
                            @else rounded-full bg-rose-100 border border-rose-300 text-rose-900 font-bold @endif">
                            @if($po->status === 'pending') PERLU DIPASOK
                            @elseif($po->status === 'approved') SIAP DIKIRIM
                            @elseif($po->status === 'received') DITERIMA TOKO
                            @else DITOLAK @endif
                        </span>
                    </div>
                </div>

                @if($po->notes)
                    <div class="text-xs bg-white border border-[#E2E8F0] rounded-lg px-3 py-2 text-[#475569]">
                        Catatan Kasir: {{ $po->notes }}
                    </div>
                @endif

                <table class="w-full text-xs">
                    <thead class="text-[#475569] border-b border-[#CBD5E1]">
                    <tr>
                        <th class="py-1.5 text-left">Barcode</th>
                        <th class="py-1.5 text-left">Produk</th>
                        <th class="py-1.5 text-right">Jumlah Diminta</th>
                        <th class="py-1.5 text-right">Harga Beli</th>
                        <th class="py-1.5 text-right">Subtotal</th>
                    </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E2E8F0]">
                    @foreach($po->items as $item)
                        <tr>
                            <td class="py-2 font-mono text-[#475569]">{{ $item->product->barcode }}</td>
                            <td class="py-2 font-bold text-[#1E2433]">{{ $item->product->name }}</td>
                            <td class="py-2 text-right font-extrabold text-[#1E2433] sk-num">{{ $item->qty_ordered }} {{ $item->product->unit }}</td>
                            <td class="py-2 text-right text-[#475569] sk-num">Rp {{ number_format($item->buy_price, 0, ',', '.') }}</td>
                            <td class="py-2 text-right font-bold text-[#1E2433] sk-num">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>

                @if($po->status === 'pending')
                    <div class="flex flex-wrap gap-2 pt-2 border-t border-[#E2E8F0] text-xs">
                        <form method="POST" action="{{ route('distributor.supply.approve', $po) }}" class="flex gap-2">
                            @csrf
                            <input type="text" name="catatan" placeholder="Catatan pengiriman (opsional)" class="sk-input px-2.5 py-1.5 text-xs">
                            <button type="submit" class="sk-btn-primary px-3.5 py-1.5 text-xs shrink-0">
                                Setujui &amp; Siap Pasok
                            </button>
                        </form>
                        <form method="POST" action="{{ route('distributor.supply.reject', $po) }}" class="flex gap-2">
                            @csrf
                            <input type="text" name="catatan" placeholder="Alasan penolakan *" required class="sk-input px-2.5 py-1.5 text-xs">
                            <button type="submit" class="px-3.5 py-1.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs shrink-0 transition">
                                Tolak
                            </button>
                        </form>
                    </div>
                @elseif($po->review_note)
                    <div class="text-xs text-[#475569] pt-1">Catatan Distributor: {{ $po->review_note }}</div>
                @endif
            </div>
        @empty
            <p class="text-sm text-[#475569] py-6 text-center">Belum ada permintaan supply barang dari toko.</p>
        @endforelse
    </div>

    <!-- Monitor Stok Produk di Toko -->
    <div class="sk-card overflow-hidden">
        <div class="px-5 py-4 border-b border-[#E2E8F0]">
            <h2 class="text-base font-extrabold text-[#1E2433]">Monitor Stok Produk Toko (Pemasok Anda)</h2>
        </div>
        <div class="sk-table-wrap">
            <table class="sk-table">
                <thead class="sk-thead">
                <tr>
                    <th class="py-3 px-4">Produk</th>
                    <th class="py-3 px-4">Kategori</th>
                    <th class="py-3 px-4 text-right">Stok Toko</th>
                    <th class="py-3 px-4 text-right">Min Stok</th>
                    <th class="py-3 px-4 text-right">Status</th>
                </tr>
                </thead>
                <tbody class="sk-tbody text-xs">
                @forelse($suppliedProducts as $prod)
                    <tr>
                        <td class="py-3 px-4 font-bold text-[#1E2433]">{{ $prod->name }}</td>
                        <td class="py-3 px-4 text-[#475569]">{{ $prod->category?->name ?? '-' }}</td>
                        <td class="py-3 px-4 text-right font-extrabold sk-num {{ $prod->isLowStock() ? 'text-rose-700' : 'text-[#1E2433]' }}">
                            {{ $prod->stock }} {{ $prod->unit }}
                        </td>
                        <td class="py-3 px-4 text-right text-[#475569] sk-num">{{ $prod->min_stock }} {{ $prod->unit }}</td>
                        <td class="py-3 px-4 text-right">
                            @if($prod->isLowStock())
                                <span class="px-2.5 py-0.5 rounded-full bg-rose-100 border border-rose-300 text-rose-800 font-bold">Perlu Restok</span>
                            @else
                                <span class="px-2.5 py-0.5 rounded-full bg-emerald-100 border border-emerald-300 text-emerald-900 font-bold">Aman</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-8 text-center text-sm text-[#475569]">Belum ada produk tertaut ke distributor ini.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
