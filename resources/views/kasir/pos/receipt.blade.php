@extends('layouts.app')

@section('title', 'Struk Transaksi')
@section('heading', 'Struk Pembayaran')

@section('content')
<div class="max-w-md mx-auto sk-card p-6">
    <div class="text-center border-b border-dashed border-[#CBD5E1] pb-4 mb-4">
        <div class="text-lg font-extrabold text-[#1E2433]">UMKM TJSL</div>
        <div class="text-xs font-mono text-[#475569] mt-0.5">{{ $transaction->invoice_number }}</div>
        <div class="text-xs text-[#475569] sk-num">{{ $transaction->paid_at?->format('d/m/Y H:i') }} · Kasir: {{ $transaction->cashier->name }}</div>
    </div>

    <div class="space-y-2.5 text-sm border-b border-dashed border-[#CBD5E1] pb-4 mb-4">
        @foreach($transaction->items as $item)
            <div class="flex justify-between gap-2">
                <div>
                    <div class="font-bold text-[#1E2433]">{{ $item->product_name }}</div>
                    <div class="text-xs text-[#475569] sk-num">{{ $item->qty }} × Rp {{ number_format($item->sell_price, 0, ',', '.') }}</div>
                </div>
                <div class="font-bold text-[#1E2433] sk-num">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</div>
            </div>
        @endforeach
    </div>

    <div class="space-y-1.5 text-sm">
        <div class="flex justify-between text-[#475569]">
            <span>Subtotal</span>
            <span class="sk-num font-semibold text-[#1E2433]">Rp {{ number_format($transaction->subtotal, 0, ',', '.') }}</span>
        </div>
        @if($transaction->discount > 0)
            <div class="flex justify-between text-rose-700">
                <span>Diskon</span>
                <span class="sk-num font-bold">-Rp {{ number_format($transaction->discount, 0, ',', '.') }}</span>
            </div>
        @endif
        <div class="flex justify-between font-extrabold text-base text-[#1E2433] pt-2 border-t border-[#E2E8F0]">
            <span>Total</span>
            <span class="sk-num">Rp {{ number_format($transaction->total_amount, 0, ',', '.') }}</span>
        </div>
        <div class="flex justify-between text-xs text-[#475569] pt-1">
            <span>Uang Bayar ({{ strtoupper($transaction->payment_method) }})</span>
            <span class="sk-num font-bold text-[#1E2433]">Rp {{ number_format($transaction->paid_amount, 0, ',', '.') }}</span>
        </div>
        <div class="flex justify-between text-xs text-[#475569]">
            <span>Kembalian</span>
            <span class="sk-num font-bold text-[#1E2433]">Rp {{ number_format($transaction->change_amount, 0, ',', '.') }}</span>
        </div>
        @if($transaction->qris_reference)
            <div class="text-xs font-mono text-[#475569] pt-1">Ref QRIS: {{ $transaction->qris_reference }}</div>
        @endif
    </div>

    <div class="mt-6 flex gap-2.5">
        <button onclick="window.print()" class="sk-btn-secondary flex-1 py-2.5 px-4 text-xs">Cetak Struk</button>
        <a href="{{ route('pos.index') }}" class="sk-btn-primary flex-1 py-2.5 px-4 text-xs">Kembali ke POS</a>
    </div>
</div>
@endsection
