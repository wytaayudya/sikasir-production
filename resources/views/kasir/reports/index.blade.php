@extends('layouts.app')

@section('title', 'Laporan')
@section('heading', 'Laporan Penjualan, Stok & Kasir')

@section('content')
<div class="space-y-6">
    <div class="sk-card p-5">
        <form method="GET" action="{{ route('reports.index') }}" class="flex flex-wrap gap-3 items-end text-sm">
            <div>
                <label class="sk-label">Dari Tanggal</label>
                <input type="date" name="from" value="{{ $from }}" class="sk-input px-3 py-2 text-sm sk-num">
            </div>
            <div>
                <label class="sk-label">Sampai Tanggal</label>
                <input type="date" name="to" value="{{ $to }}" class="sk-input px-3 py-2 text-sm sk-num">
            </div>
            <div>
                <label class="sk-label">Metode</label>
                <select name="payment_method" class="sk-input px-3 py-2 text-sm">
                    <option value="">Semua</option>
                    <option value="tunai" @selected($paymentMethod === 'tunai')>Tunai</option>
                    <option value="qris" @selected($paymentMethod === 'qris')>QRIS</option>
                </select>
            </div>
            <button type="submit" class="sk-btn-primary px-4 py-2 text-sm">Filter</button>
        </form>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
        <div class="sk-stat-card">
            <div class="text-xs font-bold text-[#475569]">Total Omzet</div>
            <div class="text-xl font-extrabold text-[#1E2433] sk-num mt-1">Rp {{ number_format($totalRevenue, 0, ',', '.') }}</div>
        </div>
        <div class="sk-stat-card">
            <div class="text-xs font-bold text-[#475569]">Penjualan Tunai</div>
            <div class="text-xl font-extrabold text-[#1E2433] sk-num mt-1">Rp {{ number_format($totalTunai, 0, ',', '.') }}</div>
        </div>
        <div class="sk-stat-card">
            <div class="text-xs font-bold text-[#475569]">Penjualan QRIS</div>
            <div class="text-xl font-extrabold text-[#1E2433] sk-num mt-1">Rp {{ number_format($totalQris, 0, ',', '.') }}</div>
        </div>
        <div class="sk-banner-dark p-4 rounded-2xl text-white">
            <div class="text-xs font-bold text-[#FCD34D]">Estimasi Laba Kotor</div>
            <div class="text-xl font-extrabold sk-num mt-1">Rp {{ number_format($grossProfit, 0, ',', '.') }}</div>
        </div>
    </div>

    <div class="sk-card overflow-hidden">
        <div class="px-5 py-4 border-b border-[#E2E8F0]">
            <h2 class="text-base font-extrabold text-[#1E2433] sk-num">Riwayat Transaksi ({{ $transactions->count() }})</h2>
        </div>
        <div class="sk-table-wrap">
            <table class="sk-table">
                <thead class="sk-thead">
                <tr>
                    <th class="py-3 px-4">Invoice</th>
                    <th class="py-3 px-4">Waktu</th>
                    <th class="py-3 px-4">Kasir</th>
                    <th class="py-3 px-4">Metode</th>
                    <th class="py-3 px-4 text-right">Total</th>
                </tr>
                </thead>
                <tbody class="sk-tbody text-xs">
                @forelse($transactions as $trx)
                    <tr>
                        <td class="py-3 px-4 font-mono font-bold text-[#1E2433]">{{ $trx->invoice_number }}</td>
                        <td class="py-3 px-4 text-[#475569] sk-num">{{ $trx->paid_at?->format('d/m/Y H:i') }}</td>
                        <td class="py-3 px-4 font-medium text-[#1E2433]">{{ $trx->cashier->name }}</td>
                        <td class="py-3 px-4 uppercase font-bold text-[#475569]">{{ $trx->payment_method }}</td>
                        <td class="py-3 px-4 text-right font-extrabold text-[#1E2433] sk-num">Rp {{ number_format($trx->total_amount, 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-8 text-center text-sm text-[#475569]">Tidak ada transaksi pada periode ini.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="sk-card overflow-hidden">
        <div class="px-5 py-4 border-b border-[#E2E8F0]">
            <h2 class="text-base font-extrabold text-[#1E2433]">Mutasi Stok (Stock Ledger) Terbaru</h2>
        </div>
        <div class="sk-table-wrap">
            <table class="sk-table">
                <thead class="sk-thead">
                <tr>
                    <th class="py-3 px-4">Waktu</th>
                    <th class="py-3 px-4">Produk</th>
                    <th class="py-3 px-4">Tipe</th>
                    <th class="py-3 px-4">Perubahan</th>
                    <th class="py-3 px-4">Stok</th>
                    <th class="py-3 px-4">Catatan</th>
                </tr>
                </thead>
                <tbody class="sk-tbody text-xs">
                @foreach($stockLedgers as $ledger)
                    <tr>
                        <td class="py-2.5 px-4 text-[#475569] sk-num">{{ $ledger->created_at?->format('d/m/Y H:i') }}</td>
                        <td class="py-2.5 px-4 font-bold text-[#1E2433]">{{ $ledger->product->name }}</td>
                        <td class="py-2.5 px-4 uppercase font-bold text-[#475569]">{{ $ledger->type }}</td>
                        <td class="py-2.5 px-4 font-extrabold sk-num {{ $ledger->qty_change < 0 ? 'text-rose-700' : 'text-emerald-800' }}">
                            {{ $ledger->qty_change >= 0 ? '+'.$ledger->qty_change : $ledger->qty_change }}
                        </td>
                        <td class="py-2.5 px-4 sk-num font-semibold text-[#1E2433]">{{ $ledger->stock_before }} → {{ $ledger->stock_after }}</td>
                        <td class="py-2.5 px-4 text-[#475569]">{{ $ledger->note }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
