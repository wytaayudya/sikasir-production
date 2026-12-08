@extends('layouts.app')

@section('title', 'Pembayaran QRIS')
@section('heading', 'Pembayaran QRIS')

@section('content')
<div class="sk-card overflow-hidden">
    <div class="sk-table-wrap">
        <table class="sk-table">
            <thead class="sk-thead">
            <tr>
                <th class="py-3 px-4">Invoice</th>
                <th class="py-3 px-4">Kasir</th>
                <th class="py-3 px-4">Tanggal</th>
                <th class="py-3 px-4">Status</th>
                <th class="py-3 px-4 text-right">Total</th>
                <th class="py-3 px-4">Detail</th>
            </tr>
            </thead>
            <tbody class="sk-tbody text-xs">
            @forelse($transactions as $transaction)
                <tr>
                    <td class="py-3 px-4 font-mono font-bold">{{ $transaction->invoice_number }}</td>
                    <td class="py-3 px-4">{{ $transaction->cashier?->name }}</td>
                    <td class="py-3 px-4">{{ $transaction->created_at->format('d/m/Y H:i') }}</td>
                    <td class="py-3 px-4">{{ strtoupper($transaction->payment_status ?? '-') }}</td>
                    <td class="py-3 px-4 text-right font-bold sk-num">Rp {{ number_format($transaction->total_amount, 0, ',', '.') }}</td>
                    <td class="py-3 px-4"><a class="font-bold underline decoration-[#F59E0B]" href="{{ route('admin.payments.show', $transaction) }}">Lihat timeline</a></td>
                </tr>
            @empty
                <tr><td colspan="6" class="py-8 text-center text-[#475569]">Belum ada transaksi QRIS.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-4">{{ $transactions->links() }}</div>
</div>
@endsection
