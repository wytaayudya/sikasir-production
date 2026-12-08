@extends('layouts.app')

@section('title', 'Detail Pembayaran')
@section('heading', 'Detail Pembayaran QRIS')

@section('content')
<div class="max-w-3xl mx-auto space-y-5">
    <div class="sk-card p-5 space-y-2">
        <div class="flex flex-wrap justify-between gap-3">
            <div>
                <div class="text-xs text-[#475569]">Invoice</div>
                <div class="font-mono font-extrabold">{{ $transaction->invoice_number }}</div>
            </div>
            <div class="text-right">
                <div class="text-xs text-[#475569]">Status pembayaran</div>
                <div class="font-extrabold uppercase">{{ $transaction->payment_status ?? '-' }}</div>
            </div>
        </div>
        <div class="grid sm:grid-cols-2 gap-3 text-sm text-[#475569]">
            <div>Kasir: <strong class="text-[#1E2433]">{{ $transaction->cashier?->name }}</strong></div>
            <div>Total: <strong class="text-[#1E2433] sk-num">Rp {{ number_format($transaction->total_amount, 0, ',', '.') }}</strong></div>
            <div>Dibuat: {{ $transaction->created_at->format('d/m/Y H:i:s') }}</div>
            <div>Lunas: {{ $transaction->paid_at?->format('d/m/Y H:i:s') ?? '-' }}</div>
        </div>
    </div>

    <div class="sk-card p-5">
        <h2 class="font-extrabold mb-4">Timeline Status Pembayaran</h2>
        <ol class="space-y-4">
            @forelse($transaction->paymentStatusLogs as $log)
                <li class="relative border-l-2 border-[#F59E0B] pl-4 pb-1">
                    <div class="font-bold">{{ $log->from_status ? strtoupper($log->from_status).' -> ' : '' }}{{ strtoupper($log->to_status) }}</div>
                    <div class="text-xs text-[#475569]">{{ $log->created_at->format('d/m/Y H:i:s') }} · {{ strtoupper($log->source) }}</div>
                    @if($log->note)<div class="text-sm mt-1">{{ $log->note }}</div>@endif
                </li>
            @empty
                <li class="text-sm text-[#475569]">Belum ada catatan perubahan status.</li>
            @endforelse
        </ol>
    </div>

    <a href="{{ route('admin.payments.index') }}" class="sk-btn-secondary inline-block px-4 py-2 text-sm">Kembali ke pembayaran</a>
</div>
@endsection
