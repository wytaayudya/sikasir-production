@extends('layouts.app')

@section('title', 'Daftar Distributor')
@section('heading', 'Daftar & Pengelolaan Distributor')

@section('content')
<div class="space-y-6">
    <!-- Ringkasan Cepat -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="sk-stat-card">
            <div class="text-xs font-bold text-[#475569]">Total Distributor</div>
            <div class="text-2xl font-extrabold text-[#1E2433] sk-num mt-1">{{ $distributors->count() }}</div>
        </div>
        <div class="sk-stat-card">
            <div class="text-xs font-bold text-[#475569]">Memiliki Email Aktif</div>
            <div class="text-2xl font-extrabold text-[#1E2433] sk-num mt-1">
                {{ $distributors->filter(fn ($d) => $d->is_active && filled($d->email))->count() }}
            </div>
        </div>
        <div class="sk-stat-card">
            <div class="text-xs font-bold text-[#475569]">Produk Stok Menipis</div>
            <div class="text-2xl font-extrabold text-rose-700 sk-num mt-1">{{ $lowStockProducts->count() }}</div>
        </div>
    </div>

    <!-- Tambah Distributor -->
    <div class="sk-card p-5">
        <div class="mb-3">
            <h2 class="text-base font-extrabold text-[#1E2433]">Tambah Distributor Baru</h2>
            <p class="text-xs text-[#475569] mt-0.5">Kelola master data distributor beserta alamat email untuk pengiriman Purchase Order (PO).</p>
        </div>
        <form method="POST" action="{{ route('distributors.store') }}" class="grid grid-cols-1 md:grid-cols-4 gap-3 text-sm">
            @csrf
            <div>
                <label class="sk-label">Nama Distributor *</label>
                <input type="text" name="name" placeholder="Contoh: PT Sumber Makmur" required class="sk-input px-3 py-2 text-sm">
            </div>
            <div>
                <label class="sk-label">No. Telepon / WA</label>
                <input type="text" name="phone" placeholder="08xxxxxxxxxx" class="sk-input px-3 py-2 text-sm">
            </div>
            <div>
                <label class="sk-label">Email Distributor</label>
                <input type="email" name="email" placeholder="order@distributor.com" class="sk-input px-3 py-2 text-sm">
            </div>
            <div class="flex flex-col justify-end">
                <label class="sk-label">Alamat</label>
                <div class="flex gap-2">
                    <input type="text" name="address" placeholder="Alamat gudang / kantor" class="sk-input flex-1 px-3 py-2 text-sm">
                    <button type="submit" class="sk-btn-primary px-4 py-2 text-sm shrink-0">Simpan</button>
                </div>
            </div>
        </form>
    </div>

    <!-- Tabel Daftar Distributor -->
    <div class="sk-card overflow-hidden">
        <div class="px-5 py-4 border-b border-[#E2E8F0] flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-base font-extrabold text-[#1E2433]">Daftar Distributor Terdaftar</h2>
                <p class="text-xs text-[#475569] mt-0.5">Klik nama distributor atau jumlah produk untuk melihat daftar barang &amp; barcode yang disuplai, atau klik Buat PO untuk langsung mengajukan pesanan.</p>
            </div>
        </div>
        <div class="sk-table-wrap">
            <table class="sk-table">
                <thead class="sk-thead">
                <tr>
                    <th class="py-3 px-4">Distributor</th>
                    <th class="py-3 px-4">Kontak &amp; Email</th>
                    <th class="py-3 px-4">Alamat</th>
                    <th class="py-3 px-4">Relasi</th>
                    <th class="py-3 px-4 text-right">Aksi</th>
                </tr>
                </thead>
                <tbody class="sk-tbody">
                @forelse($distributors as $dist)
                    <tr>
                        <td class="py-3.5 px-4">
                            <button type="button"
                                    class="open-dist-products-btn text-left font-bold text-[#1E2433] hover:text-[#D97706] underline decoration-[#F59E0B]/60 decoration-2 underline-offset-2 transition"
                                    data-id="{{ $dist->id }}"
                                    data-name="{{ $dist->name }}"
                                    data-phone="{{ $dist->phone ?: '-' }}"
                                    data-email="{{ $dist->email ?: '' }}"
                                    data-address="{{ $dist->address ?: '-' }}"
                                    data-active="{{ $dist->is_active ? '1' : '0' }}">
                                {{ $dist->name }}
                            </button>
                            <div>
                                <span class="mt-1 inline-flex px-2 py-0.5 text-[10px] {{ $dist->is_active ? 'sk-badge-amber' : 'sk-badge-slate' }}">
                                    {{ $dist->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </div>
                        </td>
                        <td class="py-3.5 px-4 text-xs text-[#475569]">
                            <div class="font-semibold text-[#1E2433]">{{ $dist->phone ?: '-' }}</div>
                            @if($dist->email)
                                <div class="font-mono text-[#475569] mt-0.5">{{ $dist->email }}</div>
                            @else
                                <div class="text-rose-700 font-semibold mt-0.5">Belum ada email</div>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 text-xs text-[#475569]">{{ $dist->address ?: '-' }}</td>
                        <td class="py-3.5 px-4 text-xs">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <button type="button"
                                        class="open-dist-products-btn sk-badge-amber px-2.5 py-1 text-[11px] hover:brightness-95 transition sk-num"
                                        data-id="{{ $dist->id }}"
                                        data-name="{{ $dist->name }}"
                                        data-phone="{{ $dist->phone ?: '-' }}"
                                        data-email="{{ $dist->email ?: '' }}"
                                        data-address="{{ $dist->address ?: '-' }}"
                                        data-active="{{ $dist->is_active ? '1' : '0' }}">
                                    Lihat {{ $dist->products_count }} Produk &amp; Barcode
                                </button>
                                <span class="sk-badge-slate px-2 py-0.5 text-[10px] sk-num">{{ $dist->purchase_orders_count }} PO</span>
                            </div>
                        </td>
                        <td class="py-3.5 px-4 text-right whitespace-nowrap">
                            <div class="inline-flex items-center justify-end gap-1.5">
                                @if($dist->is_active)
                                    <a href="{{ route('receiving.index', ['distributor_id' => $dist->id]) }}"
                                       class="sk-btn-primary px-3 py-1.5 text-xs">
                                        Buat PO
                                    </a>
                                @else
                                    <button type="button" disabled title="Aktifkan distributor terlebih dahulu untuk membuat PO"
                                            class="sk-btn-ghost px-3 py-1.5 text-xs opacity-50 cursor-not-allowed">
                                        Buat PO
                                    </button>
                                @endif
                                <button type="button"
                                        onclick="document.getElementById('edit-dist-{{ $dist->id }}').classList.toggle('hidden')"
                                        class="sk-btn-ghost hover:!border-[#F59E0B] px-3 py-1.5 text-xs">
                                    Edit
                                </button>
                            </div>
                        </td>
                    </tr>
                    <tr id="edit-dist-{{ $dist->id }}" class="hidden bg-[#F8FAFC]">
                        <td colspan="5" class="p-5 border-t border-[#CBD5E1]">
                            <form method="POST" action="{{ route('distributors.update', $dist) }}" class="grid grid-cols-1 md:grid-cols-5 gap-3.5 text-xs">
                                @csrf
                                @method('PUT')
                                <div>
                                    <label class="sk-label">Nama Distributor *</label>
                                    <input type="text" name="name" value="{{ $dist->name }}" required placeholder="Nama Distributor *" class="sk-input px-3 py-2 text-xs">
                                </div>
                                <div>
                                    <label class="sk-label">Telepon / WA</label>
                                    <input type="text" name="phone" value="{{ $dist->phone }}" placeholder="Telepon" class="sk-input px-3 py-2 text-xs">
                                </div>
                                <div>
                                    <label class="sk-label">Email</label>
                                    <input type="email" name="email" value="{{ $dist->email }}" placeholder="Email" class="sk-input px-3 py-2 text-xs">
                                </div>
                                <div>
                                    <label class="sk-label">Alamat</label>
                                    <input type="text" name="address" value="{{ $dist->address }}" placeholder="Alamat" class="sk-input px-3 py-2 text-xs">
                                </div>
                                <div class="flex items-end gap-2">
                                    <button type="button" onclick="document.getElementById('edit-dist-{{ $dist->id }}').classList.add('hidden')"
                                            class="sk-btn-ghost px-3 py-2 text-xs">Tutup</button>
                                    <button type="submit" class="sk-btn-primary flex-1 px-4 py-2 text-xs">Simpan Perubahan</button>
                                </div>
                            </form>
                            <div class="mt-4 pt-3.5 border-t border-[#E2E8F0] flex flex-wrap items-center justify-between gap-2 text-xs">
                                <div class="text-[#475569]">
                                    Status saat ini:
                                    <span class="font-bold text-[#1E2433]">{{ $dist->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                                    @if(! $dist->canBeDeleted())
                                        <span class="ml-1">· {{ $dist->deletionLockReason() }} (tidak dapat dihapus permanen)</span>
                                    @endif
                                </div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <form method="POST" action="{{ route('distributors.toggle', $dist) }}"
                                          onsubmit="return confirm('{{ $dist->is_active ? 'Nonaktifkan distributor ' . $dist->name . '?' : 'Aktifkan kembali distributor ' . $dist->name . '?' }}')">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit"
                                                class="{{ $dist->is_active ? 'sk-btn-secondary' : 'sk-btn-primary' }} px-3.5 py-2 text-xs">
                                            {{ $dist->is_active ? 'Nonaktifkan Distributor' : 'Aktifkan Distributor' }}
                                        </button>
                                    </form>
                                    @if($dist->canBeDeleted())
                                        <form method="POST" action="{{ route('distributors.destroy', $dist) }}"
                                              onsubmit="return confirm('Hapus permanen distributor {{ $dist->name }}? Tindakan ini tidak dapat dibatalkan.')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="sk-btn-danger-3d px-3.5 py-2 text-xs">
                                                Hapus Distributor
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="py-10 text-center text-sm text-[#475569]">Belum ada data distributor terdaftar.</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- MODAL DETAIL PRODUK & BARCODE PER DISTRIBUTOR -->
@php
    $distributorProductsPayload = $distributors->mapWithKeys(function ($dist) {
        return [
            $dist->id => $dist->products->map(function ($p) {
                return [
                    'id' => $p->id,
                    'barcode' => $p->barcode,
                    'name' => $p->name,
                    'category' => $p->category?->name ?? 'Tanpa Kategori',
                    'buy_price' => $p->buy_price,
                    'sell_price' => $p->sell_price,
                    'stock' => $p->stock,
                    'min_stock' => $p->min_stock,
                    'unit' => $p->unit,
                    'is_active' => $p->is_active,
                ];
            })->values(),
        ];
    });
@endphp

<div id="distributorProductsModal" class="sk-modal-backdrop fixed inset-0 z-50 hidden items-center justify-center p-4">
    <div class="sk-modal-panel w-full max-w-3xl">
        <div class="px-6 py-4 border-b border-[#E2E8F0] flex items-center justify-between bg-[#F8FAFC]">
            <div>
                <div class="flex items-center gap-2">
                    <h3 id="distModalTitle" class="font-extrabold text-base text-[#1E2433]">Produk Distributor</h3>
                    <span id="distModalStatusBadge" class="sk-badge-amber px-2 py-0.5 text-[10px]">Aktif</span>
                </div>
                <p id="distModalMeta" class="text-xs text-[#475569] mt-0.5"></p>
            </div>
            <button type="button" id="closeDistProductsModalBtn" class="sk-btn-ghost w-8 h-8 text-sm">✕</button>
        </div>

        <div class="p-6 space-y-4">
            <div id="distProductsTableWrap" class="border border-[#CBD5E1] rounded-xl overflow-hidden bg-white">
                <div class="sk-table-wrap max-h-80 overflow-y-auto">
                    <table class="sk-table">
                        <thead class="sk-thead">
                        <tr>
                            <th class="py-2.5 px-4">Barcode</th>
                            <th class="py-2.5 px-4">Produk &amp; Kategori</th>
                            <th class="py-2.5 px-4 text-right">HPP / Jual</th>
                            <th class="py-2.5 px-4 text-right">Stok</th>
                            <th class="py-2.5 px-4 text-center">Status</th>
                        </tr>
                        </thead>
                        <tbody id="distProductsTableBody" class="sk-tbody text-xs"></tbody>
                    </table>
                </div>
            </div>

            <div id="distProductsEmpty" class="hidden rounded-xl border border-dashed border-[#CBD5E1] bg-[#F8FAFC] p-6 text-center text-xs text-[#475569]">
                Belum ada produk makanan/minuman yang terhubung ke distributor ini. Anda dapat menghubungkannya melalui menu Produk.
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2.5 pt-3 border-t border-[#E2E8F0]">
                <a id="distProductsManageLink" href="{{ route('products.index') }}" class="sk-btn-ghost px-4 py-2 text-xs">
                    Filter di Halaman Produk →
                </a>
                <div class="flex items-center gap-2">
                    <a id="distModalCreatePoLink" href="{{ route('receiving.index') }}" class="sk-btn-primary px-4 py-2 text-xs">
                        Buat PO Distributor Ini →
                    </a>
                    <button type="button" id="cancelDistProductsModalBtn" class="sk-btn-secondary px-4 py-2 text-xs">Tutup</button>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const distributorProducts = @json($distributorProductsPayload);
    const productsBaseUrl = @json(route('products.index'));
    const receivingBaseUrl = @json(route('receiving.index'));

    const distModal = document.getElementById('distributorProductsModal');
    const distTitle = document.getElementById('distModalTitle');
    const distStatusBadge = document.getElementById('distModalStatusBadge');
    const distMeta = document.getElementById('distModalMeta');
    const distTableWrap = document.getElementById('distProductsTableWrap');
    const distTableBody = document.getElementById('distProductsTableBody');
    const distEmpty = document.getElementById('distProductsEmpty');
    const distManageLink = document.getElementById('distProductsManageLink');
    const distCreatePoLink = document.getElementById('distModalCreatePoLink');
    const closeDistBtn = document.getElementById('closeDistProductsModalBtn');
    const cancelDistBtn = document.getElementById('cancelDistProductsModalBtn');

    const formatRp = (n) => 'Rp ' + Number(n || 0).toLocaleString('id-ID');

    function escapeHtml(str) {
        return String(str ?? '').replace(/[&<>"']/g, (ch) => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#39;',
        }[ch]));
    }

    function openDistProductsModal(trigger) {
        if (!distModal) return;
        const id = trigger.dataset.id;
        const name = trigger.dataset.name;
        const phone = trigger.dataset.phone;
        const email = trigger.dataset.email;
        const address = trigger.dataset.address;
        const isActive = trigger.dataset.active === '1';

        if (distTitle) distTitle.textContent = name;
        if (distStatusBadge) {
            distStatusBadge.textContent = isActive ? 'Aktif' : 'Nonaktif';
            distStatusBadge.className = (isActive ? 'sk-badge-amber' : 'sk-badge-slate') + ' px-2 py-0.5 text-[10px]';
        }
        if (distMeta) {
            distMeta.textContent = `Telp: ${phone} · Email: ${email || 'Belum diisi'} · ${address}`;
        }
        if (distManageLink) {
            distManageLink.href = `${productsBaseUrl}?distributor_id=${encodeURIComponent(id)}`;
        }
        if (distCreatePoLink) {
            distCreatePoLink.href = `${receivingBaseUrl}?distributor_id=${encodeURIComponent(id)}`;
            distCreatePoLink.classList.toggle('hidden', !isActive);
        }

        const items = distributorProducts[id] || [];
        if (distTableBody) {
            distTableBody.innerHTML = '';
            items.forEach((item) => {
                const isLow = item.stock <= item.min_stock;
                const tr = document.createElement('tr');
                tr.innerHTML = `
                    <td class="py-2.5 px-4 whitespace-nowrap">
                        <span class="font-mono font-bold px-2 py-0.5 rounded bg-[#FEF3C7] border border-[#FCD34D] text-[#1E2433]">${escapeHtml(item.barcode)}</span>
                    </td>
                    <td class="py-2.5 px-4">
                        <div class="font-bold text-[#1E2433]">${escapeHtml(item.name)}</div>
                        <div class="text-[11px] text-[#475569]">${escapeHtml(item.category)} · ${escapeHtml(item.unit)}</div>
                    </td>
                    <td class="py-2.5 px-4 text-right sk-num">
                        <div class="text-[#475569]">HPP: ${formatRp(item.buy_price)}</div>
                        <div class="font-extrabold text-[#1E2433]">Jual: ${formatRp(item.sell_price)}</div>
                    </td>
                    <td class="py-2.5 px-4 text-right sk-num">
                        <span class="font-extrabold ${isLow ? 'text-rose-700' : 'text-[#1E2433]'}">${item.stock}</span>
                        <span class="text-[#475569] block text-[10px]">min ${item.min_stock}</span>
                    </td>
                    <td class="py-2.5 px-4 text-center">
                        <span class="px-2 py-0.5 text-[10px] ${item.is_active ? 'sk-badge-amber' : 'sk-badge-slate'}">
                            ${item.is_active ? 'Aktif' : 'Nonaktif'}
                        </span>
                    </td>
                `;
                distTableBody.appendChild(tr);
            });
        }

        distTableWrap?.classList.toggle('hidden', items.length === 0);
        distEmpty?.classList.toggle('hidden', items.length > 0);

        distModal.classList.remove('hidden');
        distModal.classList.add('flex');
    }

    function closeDistProductsModal() {
        if (!distModal) return;
        distModal.classList.add('hidden');
        distModal.classList.remove('flex');
    }

    document.querySelectorAll('.open-dist-products-btn').forEach((btn) => {
        btn.addEventListener('click', () => openDistProductsModal(btn));
    });
    closeDistBtn?.addEventListener('click', closeDistProductsModal);
    cancelDistBtn?.addEventListener('click', closeDistProductsModal);
    distModal?.addEventListener('click', (e) => {
        if (e.target === distModal) closeDistProductsModal();
    });
})();
</script>
@endpush
