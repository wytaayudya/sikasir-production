@extends('layouts.app')

@section('title', 'Pengajuan Stok Opname')
@section('heading', 'Penyesuaian Stok (Stok Opname)')

@section('content')
<div class="space-y-6">
    <div class="sk-card p-5">
        <h2 class="text-base font-extrabold text-[#1E2433] mb-1">Penyesuaian Stok (Stock Opname)</h2>
        <p class="text-xs text-[#475569] mb-4">Stok produk langsung diperbarui dan tercatat ke dalam Stock Ledger serta Audit Log.</p>

        <form method="POST" action="{{ route('opname.store') }}" class="grid grid-cols-1 md:grid-cols-4 gap-3 text-sm">
            @csrf
            <div>
                <label class="sk-label">Produk *</label>
                <select name="product_id" id="opnameProduct" required class="sk-input px-3 py-2 text-sm">
                    @foreach($products as $product)
                        <option value="{{ $product->id }}" data-stock="{{ $product->stock }}">
                            {{ $product->name }} (Stok Sistem: {{ $product->stock }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="sk-label">Stok Fisik *</label>
                <input type="number" name="physical_stock" id="physicalStock" min="0" required
                       class="sk-input px-3 py-2 text-sm font-bold">
            </div>
            <div>
                <label class="sk-label">Estimasi Selisih</label>
                <div id="diffPreview" class="rounded-xl border border-[#CBD5E1] bg-[#FEF3C7]/60 px-3 py-2 font-extrabold text-[#1E2433] sk-num">-</div>
            </div>
            <div>
                <label class="sk-label">Alasan Wajib *</label>
                <input type="text" name="reason" placeholder="Contoh: Barang rusak / salah hitung" required
                       class="sk-input px-3 py-2 text-sm">
            </div>
            <div class="md:col-span-4 flex justify-end">
                <button type="submit" class="sk-btn-primary px-4 py-2 text-sm">
                    Simpan Penyesuaian Opname
                </button>
            </div>
        </form>
    </div>

    <div class="sk-card overflow-hidden">
        <div class="px-5 py-4 border-b border-[#E2E8F0]">
            <h2 class="text-base font-extrabold text-[#1E2433]">Riwayat Stok Opname</h2>
        </div>
        <div class="sk-table-wrap">
            <table class="sk-table">
                <thead class="sk-thead">
                <tr>
                    <th class="py-3 px-4">Tanggal</th>
                    <th class="py-3 px-4">Produk</th>
                    <th class="py-3 px-4">Sistem / Fisik / Selisih</th>
                    <th class="py-3 px-4">Alasan</th>
                    <th class="py-3 px-4">Status &amp; Catatan</th>
                </tr>
                </thead>
                <tbody class="sk-tbody">
                @forelse($requests as $req)
                    <tr>
                        <td class="py-3 px-4 text-xs text-[#475569] sk-num">{{ $req->created_at->format('d/m/Y H:i') }}</td>
                        <td class="py-3 px-4 font-bold text-[#1E2433]">{{ $req->product->name }}</td>
                        <td class="py-3 px-4 text-xs sk-num text-[#475569]">
                            Sistem: {{ $req->system_stock }} · Fisik: <strong class="text-[#1E2433]">{{ $req->physical_stock }}</strong> ·
                            <span class="font-extrabold {{ $req->difference < 0 ? 'text-rose-700' : 'text-emerald-800' }}">
                                {{ $req->difference >= 0 ? '+'.$req->difference : $req->difference }}
                            </span>
                        </td>
                        <td class="py-3 px-4 text-xs text-[#1E2433]">{{ $req->reason }}</td>
                        <td class="py-3 px-4 text-xs">
                            <span class="px-2.5 py-0.5 text-[11px]
                                @if($req->status === 'pending') sk-badge-amber
                                @elseif($req->status === 'approved') rounded-full bg-emerald-100 border border-emerald-300 text-emerald-900 font-bold
                                @else rounded-full bg-rose-100 border border-rose-300 text-rose-900 font-bold @endif">
                                {{ strtoupper($req->status) }}
                            </span>
                            @if($req->catatan)
                                <div class="text-[#475569] mt-1">Catatan: {{ $req->catatan }}</div>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-8 text-center text-sm text-[#475569]">Belum ada riwayat stock opname.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const select = document.getElementById('opnameProduct');
    const physical = document.getElementById('physicalStock');
    const preview = document.getElementById('diffPreview');
    if (!select || !physical || !preview) return;

    function updateDiff() {
        const opt = select.options[select.selectedIndex];
        const sys = parseInt(opt?.dataset?.stock || '0', 10);
        if (physical.value === '') {
            preview.textContent = '-';
            return;
        }
        const diff = parseInt(physical.value, 10) - sys;
        preview.textContent = (diff >= 0 ? '+' : '') + diff;
    }

    select.addEventListener('change', updateDiff);
    physical.addEventListener('input', updateDiff);
})();
</script>
@endpush
