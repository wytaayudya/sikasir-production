@extends('layouts.app')

@section('title', 'Pantau Pembayaran QRIS')
@section('heading', 'Pantau Pembayaran QRIS')

@section('content')
<div class="max-w-xl mx-auto sk-card p-6 text-center space-y-4"
     id="qrisMonitor"
     data-status-url="{{ route('qris.status', $transaction) }}"
     data-check-url="{{ route('qris.check', $transaction) }}"
     data-cancel-url="{{ route('qris.cancel', $transaction) }}"
     data-receipt-url="{{ route('pos.receipt', $transaction) }}"
     data-expires="{{ $transaction->qris_expires_at?->toIso8601String() }}">
    <div>
        <div class="font-mono text-xs text-[#475569]">{{ $transaction->invoice_number }}</div>
        <div class="text-2xl font-extrabold sk-num mt-1">Rp {{ number_format($transaction->total_amount, 0, ',', '.') }}</div>
    </div>
    @if($transaction->payment_status === 'pending')
        <img src="{{ route('qris.image', $transaction) }}" alt="QR pembayaran Midtrans Sandbox" class="mx-auto w-64 h-64 border border-[#CBD5E1] rounded-xl p-2">
    @endif
    <p id="monitorStatus" role="status" aria-live="polite" class="font-bold text-amber-700">
        {{ $transaction->payment_status === 'pending' ? 'Menunggu pembayaran...' : strtoupper($transaction->payment_status) }}
    </p>
    <p id="monitorCountdown" class="text-xs text-[#475569]"></p>
    <div id="monitorError" role="alert" class="hidden text-sm text-rose-700"></div>
    <div id="monitorActions" class="{{ $transaction->payment_status === 'pending' ? 'flex' : 'hidden' }} justify-center gap-2">
        <button id="monitorCancel" class="sk-btn-ghost px-4 py-2 text-sm">Batal</button>
        <button id="monitorCheck" class="sk-btn-secondary px-4 py-2 text-sm">Cek status</button>
    </div>
    <a href="{{ route('transactions.index') }}" class="inline-block sk-btn-primary px-4 py-2 text-sm">Kembali ke riwayat</a>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const root = document.getElementById('qrisMonitor');
    const status = document.getElementById('monitorStatus');
    const countdown = document.getElementById('monitorCountdown');
    const error = document.getElementById('monitorError');
    const actions = document.getElementById('monitorActions');
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const showError = (message) => { error.textContent = message; error.classList.remove('hidden'); };
    const getStatus = async (url, method = 'GET') => {
        const response = await fetch(url, { method, headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf } });
        const data = await response.json();
        if (!response.ok) throw new Error(data.message || 'Permintaan gagal.');
        return data;
    };
    const updateStatus = (data) => {
        if (data.payment_status === 'paid') {
            window.location.assign(data.receipt_url || root.dataset.receiptUrl);
        } else if (['expired', 'cancelled'].includes(data.payment_status)) {
            status.textContent = data.payment_status === 'expired' ? 'QRIS kedaluwarsa.' : 'Pembayaran dibatalkan.';
            status.className = 'font-bold text-rose-700';
            actions.classList.add('hidden');
            countdown.textContent = '';
        }
    };
    const poll = async () => {
        try { updateStatus(await getStatus(root.dataset.statusUrl)); }
        catch (exception) { showError(exception.message); }
    };

    const expiry = new Date(root.dataset.expires).getTime();
    const updateCountdown = () => {
        if (!expiry) return;
        const seconds = Math.max(0, Math.floor((expiry - Date.now()) / 1000));
        countdown.textContent = `Berlaku ${Math.floor(seconds / 60)}:${String(seconds % 60).padStart(2, '0')}`;
    };
    updateCountdown();
    window.setInterval(updateCountdown, 1000);
    if (!actions.classList.contains('hidden')) window.setInterval(poll, 3000);
    document.getElementById('monitorCheck')?.addEventListener('click', async () => {
        try { updateStatus(await getStatus(root.dataset.checkUrl, 'POST')); }
        catch (exception) { showError(exception.message); }
    });
    document.getElementById('monitorCancel')?.addEventListener('click', async () => {
        if (!window.confirm('Batalkan pembayaran QRIS ini?')) return;
        try { updateStatus(await getStatus(root.dataset.cancelUrl, 'POST')); }
        catch (exception) { showError(exception.message); }
    });
})();
</script>
@endpush
