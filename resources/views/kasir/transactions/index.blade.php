@extends('layouts.app')

@section('title', 'Riwayat Transaksi')
@section('heading', 'Riwayat Transaksi')

@section('content')
<div class="space-y-5">
    <form method="GET" class="sk-card p-4 grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
        <div>
            <label class="sk-label" for="status">Status pembayaran</label>
            <select id="status" name="status" class="sk-input px-3 py-2 text-sm">
                <option value="">Semua status</option>
                @foreach(['pending' => 'Menunggu', 'paid' => 'Lunas', 'expired' => 'Kedaluwarsa', 'cancelled' => 'Dibatalkan'] as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="sk-label" for="from">Dari tanggal</label>
            <input id="from" type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="sk-input px-3 py-2 text-sm">
        </div>
        <div>
            <label class="sk-label" for="to">Sampai tanggal</label>
            <input id="to" type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="sk-input px-3 py-2 text-sm">
        </div>
        <button class="sk-btn-primary py-2.5 px-4 text-sm">Terapkan filter</button>
    </form>

    <div class="sk-card overflow-hidden">
        <div class="sk-table-wrap">
            <table class="sk-table">
                <thead class="sk-thead">
                <tr>
                    <th class="py-3 px-4">Invoice</th>
                    <th class="py-3 px-4">Tanggal</th>
                    <th class="py-3 px-4">Metode</th>
                    <th class="py-3 px-4">Status</th>
                    <th class="py-3 px-4 text-right">Total</th>
                    <th class="py-3 px-4">Aksi</th>
                </tr>
                </thead>
                <tbody class="sk-tbody text-xs">
                @forelse($transactions as $transaction)
                    @php
                        $statusStyle = match($transaction->payment_status) {
                            'paid' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                            'pending' => 'bg-amber-100 text-amber-800 border-amber-200',
                            'expired' => 'bg-slate-100 text-slate-700 border-slate-200',
                            default => 'bg-rose-100 text-rose-800 border-rose-200',
                        };
                        $statusLabel = ['paid' => 'LUNAS', 'pending' => 'MENUNGGU', 'expired' => 'KEDALUWARSA', 'cancelled' => 'DIBATALKAN'][$transaction->payment_status] ?? '-';
                    @endphp
                    <tr>
                        <td class="py-3 px-4 font-mono font-bold">{{ $transaction->invoice_number }}</td>
                        <td class="py-3 px-4 text-[#475569]">{{ $transaction->created_at->format('d/m/Y H:i') }}</td>
                        <td class="py-3 px-4 uppercase">{{ $transaction->payment_method }}</td>
                        <td class="py-3 px-4"><span class="inline-flex rounded-full border px-2.5 py-1 font-bold {{ $statusStyle }}">{{ $statusLabel }}</span></td>
                        <td class="py-3 px-4 text-right font-extrabold sk-num">Rp {{ number_format($transaction->total_amount, 0, ',', '.') }}</td>
                        <td class="py-3 px-4">
                            <div class="flex items-center gap-2">
                                @if($transaction->payment_method === 'qris' && $transaction->payment_status === 'pending')
                                    <a href="{{ route('transactions.qris', $transaction) }}" class="sk-btn-secondary px-2.5 py-1.5">Lihat QR</a>
                                    <button type="button" class="cancel-history-qris rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1.5 font-bold text-rose-800"
                                            data-url="{{ route('qris.cancel', $transaction) }}">Batalkan</button>
                                @elseif($transaction->payment_status === 'paid')
                                    <a href="{{ route('pos.receipt', $transaction) }}" class="font-bold underline decoration-[#F59E0B]">Struk</a>
                                @else
                                    <span class="text-[#94A3B8]">-</span>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-8 text-center text-[#475569]">Tidak ada transaksi untuk filter ini.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4">{{ $transactions->links() }}</div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.querySelectorAll('.cancel-history-qris').forEach((button) => {
    button.addEventListener('click', async () => {
        if (!window.confirm('Batalkan QRIS yang masih menunggu pembayaran?')) return;
        const response = await fetch(button.dataset.url, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            }
        });
        const result = await response.json();
        if (!response.ok) {
            window.alert(result.message || 'Status pembatalan belum terkonfirmasi.');
            return;
        }
        window.location.reload();
    });
});
</script>
@endpush
