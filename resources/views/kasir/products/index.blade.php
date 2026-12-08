@extends('layouts.app')

@section('title', 'Produk & Kategori')
@section('heading', 'Manajemen Produk & Kategori')

@section('header_actions')
    <a href="#kategori-section" class="sk-btn-ghost px-3 py-1.5 text-xs">
        <span>Kategori</span>
        <span class="sk-badge-slate px-1.5 py-0.5 text-[10px] sk-num">{{ $categories->count() }}</span>
    </a>
    <button type="button" id="openAddProductBtn" class="sk-btn-primary px-3.5 py-1.5 text-xs">
        <span>+ Tambah Produk</span>
    </button>
@endsection

@section('content')
<div class="space-y-6">
    <!-- Ringkasan Cepat -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="sk-stat-card">
            <div class="text-xs font-bold text-[#475569]">Total Produk Terdaftar</div>
            <div class="text-2xl font-extrabold text-[#1E2433] sk-num mt-1">{{ $products->count() }}</div>
        </div>
        <div class="sk-stat-card">
            <div class="text-xs font-bold text-[#475569]">Produk Aktif</div>
            <div class="text-2xl font-extrabold text-[#1E2433] sk-num mt-1">{{ $products->where('is_active', true)->count() }}</div>
        </div>
        <div class="sk-stat-card">
            <div class="text-xs font-bold text-[#475569]">Perlu Restok (&le; Min Stok)</div>
            <div class="text-2xl font-extrabold text-rose-700 sk-num mt-1">{{ $products->filter->isLowStock()->count() }}</div>
        </div>
    </div>

    <!-- Daftar Produk -->
    <div class="sk-card overflow-hidden">
        <div class="p-5 border-b border-[#E2E8F0] flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div>
                <h2 class="text-base font-extrabold text-[#1E2433]">Katalog &amp; Inventori Produk</h2>
                <p class="text-xs text-[#475569] mt-0.5">Perubahan data dan harga produk langsung berlaku di POS serta tercatat di Audit Log.</p>
            </div>
            <form method="GET" action="{{ route('products.index') }}" class="flex flex-wrap items-center gap-2">
                <select name="category_id" class="sk-input !w-auto px-3 py-2 text-xs font-semibold">
                    <option value="">Semua Kategori</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" @selected((string) $categoryId === (string) $cat->id)>{{ $cat->name }}</option>
                    @endforeach
                </select>
                <select name="distributor_id" class="sk-input !w-auto px-3 py-2 text-xs font-semibold">
                    <option value="">Semua Distributor</option>
                    @foreach($distributors as $dist)
                        <option value="{{ $dist->id }}" @selected((string) ($selectedDistributorId ?? '') === (string) $dist->id)>{{ $dist->name }}</option>
                    @endforeach
                </select>
                <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama atau barcode..."
                       class="sk-input !w-52 px-3.5 py-2 text-xs">
                <button type="submit" class="sk-btn-secondary px-4 py-2 text-xs">Filter</button>
                @if($search !== '' || $categoryId || ($selectedDistributorId ?? null))
                    <a href="{{ route('products.index') }}" class="sk-btn-ghost px-3 py-2 text-xs">Reset</a>
                @endif
            </form>
        </div>

        <div class="sk-table-wrap">
            <table class="sk-table">
                <thead class="sk-thead">
                <tr>
                    <th class="py-3 px-4">Produk &amp; Barcode</th>
                    <th class="py-3 px-4">Kategori &amp; Distributor</th>
                    <th class="py-3 px-4 text-right">HPP</th>
                    <th class="py-3 px-4 text-right">Harga Jual</th>
                    <th class="py-3 px-4 text-right">Stok</th>
                    <th class="py-3 px-4 text-center">Status</th>
                    <th class="py-3 px-4 text-right">Aksi</th>
                </tr>
                </thead>
                <tbody class="sk-tbody">
                @forelse($products as $product)
                    <tr>
                        <td class="py-3.5 px-4">
                            <div class="font-bold text-[#1E2433]">{{ $product->name }}</div>
                            <div class="text-xs font-mono text-[#475569] mt-0.5">{{ $product->barcode }} · {{ $product->unit }}</div>
                        </td>
                        <td class="py-3.5 px-4 text-xs">
                            <div class="font-semibold text-[#1E2433]">{{ $product->category?->name ?? '-' }}</div>
                            <div class="mt-0.5 {{ $product->distributor ? 'text-[#475569] font-medium' : 'text-rose-700 font-semibold' }}">
                                {{ $product->distributor?->name ?? 'Belum terhubung distributor' }}
                            </div>
                        </td>
                        <td class="py-3.5 px-4 text-right text-xs text-[#475569] font-semibold sk-num">
                            Rp {{ number_format($product->buy_price, 0, ',', '.') }}
                        </td>
                        <td class="py-3.5 px-4 text-right text-sm font-extrabold text-[#1E2433] sk-num">
                            Rp {{ number_format($product->sell_price, 0, ',', '.') }}
                        </td>
                        <td class="py-3.5 px-4 text-right text-xs sk-num">
                            <span class="font-extrabold text-sm {{ $product->isLowStock() ? 'text-rose-700' : 'text-[#1E2433]' }}">
                                {{ $product->stock }}
                            </span>
                            <span class="text-[#475569] block text-[11px]">min {{ $product->min_stock }}</span>
                        </td>
                        <td class="py-3.5 px-4 text-center">
                            <span class="px-2.5 py-0.5 text-[11px] {{ $product->is_active ? 'sk-badge-amber' : 'sk-badge-slate' }}">
                                {{ $product->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td class="py-3.5 px-4 text-right whitespace-nowrap">
                            <button type="button"
                                    onclick="document.getElementById('edit-product-{{ $product->id }}').classList.toggle('hidden')"
                                    class="sk-btn-ghost hover:!border-[#F59E0B] px-3 py-1.5 text-xs">
                                Edit
                            </button>
                        </td>
                    </tr>
                    <tr id="edit-product-{{ $product->id }}" class="hidden bg-[#F8FAFC]">
                        <td colspan="7" class="p-5 border-t border-[#CBD5E1]">
                            <form method="POST" action="{{ route('products.update', $product) }}" class="grid grid-cols-1 md:grid-cols-4 gap-3.5 text-xs">
                                @csrf
                                @method('PUT')
                                <div>
                                    <label class="sk-label">Barcode *</label>
                                    <input type="text" name="barcode" value="{{ $product->barcode }}" required class="sk-input px-3 py-2 font-mono text-xs">
                                </div>
                                <div>
                                    <label class="sk-label">Nama Produk *</label>
                                    <input type="text" name="name" value="{{ $product->name }}" required class="sk-input px-3 py-2 text-xs">
                                </div>
                                <div>
                                    <label class="sk-label">Kategori</label>
                                    <select name="category_id" class="sk-input px-3 py-2 text-xs">
                                        <option value="">-- Tanpa Kategori --</option>
                                        @foreach($categories as $cat)
                                            <option value="{{ $cat->id }}" @selected($product->category_id === $cat->id)>{{ $cat->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="sk-label">Distributor</label>
                                    <select name="distributor_id" class="sk-input px-3 py-2 text-xs">
                                        <option value="">-- Pilih Distributor --</option>
                                        @foreach($distributors as $dist)
                                            <option value="{{ $dist->id }}" @selected($product->distributor_id === $dist->id)>{{ $dist->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="sk-label">HPP (Rp) *</label>
                                    <input type="number" name="buy_price" value="{{ $product->buy_price }}" min="0" required class="sk-input px-3 py-2 text-xs">
                                </div>
                                <div>
                                    <label class="sk-label">Harga Jual (Rp) *</label>
                                    <input type="number" name="sell_price" value="{{ $product->sell_price }}" min="0" required class="sk-input px-3 py-2 text-xs">
                                </div>
                                <div class="grid grid-cols-2 gap-2.5">
                                    <div>
                                        <label class="sk-label">Min Stok *</label>
                                        <input type="number" name="min_stock" value="{{ $product->min_stock }}" min="0" required class="sk-input px-3 py-2 text-xs">
                                    </div>
                                    <div>
                                        <label class="sk-label">Satuan *</label>
                                        <input type="text" name="unit" value="{{ $product->unit }}" required class="sk-input px-3 py-2 text-xs">
                                    </div>
                                </div>
                                <div class="flex items-end gap-2">
                                    <button type="button" onclick="document.getElementById('edit-product-{{ $product->id }}').classList.add('hidden')"
                                            class="sk-btn-ghost px-3 py-2 text-xs">Tutup</button>
                                    <button type="submit" class="sk-btn-primary flex-1 px-4 py-2 text-xs">Simpan Perubahan</button>
                                </div>
                            </form>
                            <div class="mt-4 pt-3.5 border-t border-[#E2E8F0] flex flex-wrap items-center justify-between gap-2 text-xs">
                                <div class="text-[#475569]">
                                    Status saat ini:
                                    <span class="font-bold text-[#1E2433]">{{ $product->is_active ? 'Aktif (tampil di POS)' : 'Nonaktif (disembunyikan dari POS)' }}</span>
                                </div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <form method="POST" action="{{ route('products.toggle', $product) }}"
                                          onsubmit="return confirm('{{ $product->is_active ? 'Nonaktifkan produk ' . $product->name . ' dari POS?' : 'Aktifkan kembali produk ' . $product->name . '?' }}')">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit"
                                                class="{{ $product->is_active ? 'sk-btn-secondary' : 'sk-btn-primary' }} px-3.5 py-2 text-xs">
                                            {{ $product->is_active ? 'Nonaktifkan Produk' : 'Aktifkan Produk' }}
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('products.destroy', $product) }}"
                                          onsubmit="return confirm('Hapus permanen produk {{ $product->name }}? Tindakan ini tidak dapat dibatalkan.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="sk-btn-danger-3d px-3.5 py-2 text-xs">
                                            Hapus Produk
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="py-10 text-center text-sm text-[#475569]">Belum ada produk yang sesuai filter.</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Kategori CRUD -->
    <div id="kategori-section" class="sk-card p-5 space-y-4">
        <div>
            <h2 class="text-base font-extrabold text-[#1E2433]">Kategori Produk</h2>
            <p class="text-xs text-[#475569] mt-0.5">Kelola kelompok kategori untuk mempermudah pencarian di Kasir (POS).</p>
        </div>

        <form method="POST" action="{{ route('products.categories.store') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-2.5 text-sm">
            @csrf
            <input type="text" name="name" placeholder="Nama kategori baru *" required class="sk-input sm:col-span-4 px-3.5 py-2 text-sm">
            <input type="text" name="description" placeholder="Deskripsi singkat (opsional)" class="sk-input sm:col-span-6 px-3.5 py-2 text-sm">
            <button type="submit" class="sk-btn-secondary sm:col-span-2 px-4 py-2 text-sm">+ Kategori</button>
        </form>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 text-sm">
            @foreach($categories as $cat)
                <div class="border border-[#CBD5E1] rounded-xl p-3.5 flex items-center justify-between gap-2 bg-[#F8FAFC] shadow-sm">
                    <div class="min-w-0">
                        <div class="font-bold text-[#1E2433] truncate">{{ $cat->name }}</div>
                        <div class="text-xs text-[#475569] sk-num">{{ $cat->products_count }} produk</div>
                    </div>
                    @if($cat->products_count === 0)
                        <form method="POST" action="{{ route('products.categories.destroy', $cat) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="px-2.5 py-1 rounded-lg bg-rose-50 border border-rose-300 hover:bg-rose-600 text-rose-800 hover:text-white text-xs font-bold transition">
                                Hapus
                            </button>
                        </form>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
</div>

<!-- MODAL TAMBAH PRODUK BARU (Backdrop Blur) -->
<div id="addProductModal" class="sk-modal-backdrop fixed inset-0 z-50 hidden items-center justify-center p-4">
    <div class="sk-modal-panel w-full max-w-2xl">
        <div class="px-6 py-4 border-b border-[#E2E8F0] flex items-center justify-between bg-[#F8FAFC]">
            <div>
                <h3 class="font-extrabold text-base text-[#1E2433]">Tambah Produk Baru</h3>
                <p class="text-xs text-[#475569]">Pilih kategori, isi nama produk (barcode terisi otomatis), lalu lengkapi HPP, harga jual, dan jumlah stok.</p>
            </div>
            <button type="button" id="closeAddProductBtn" class="sk-btn-ghost w-8 h-8 text-sm">✕</button>
        </div>

        <form method="POST" action="{{ route('products.store') }}" class="p-6 space-y-4 text-sm">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="addCategorySelect" class="sk-label">Kategori *</label>
                    <select id="addCategorySelect" name="category_id" class="sk-input px-3.5 py-2 text-sm">
                        <option value="">-- Pilih Kategori --</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" data-next-barcode="{{ $nextBarcodesByCategory[$cat->id] ?? '' }}">{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="addDistributorSelect" class="sk-label">Distributor</label>
                    <select id="addDistributorSelect" name="distributor_id" class="sk-input px-3.5 py-2 text-sm">
                        <option value="">-- Pilih Distributor --</option>
                        @foreach($distributors as $dist)
                            <option value="{{ $dist->id }}">{{ $dist->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="addProductNameInput" class="sk-label">Nama Produk *</label>
                    <input id="addProductNameInput" type="text" name="name" placeholder="Contoh: Teh Botol Sosro 450ml" required class="sk-input px-3.5 py-2 text-sm">
                </div>
                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label for="addBarcodeInput" class="sk-label !mb-0">Barcode *</label>
                        <button type="button" id="autoGenerateBarcodeBtn"
                                class="text-[11px] font-bold text-[#D97706] hover:text-[#1E2433] transition">
                            Auto
                        </button>
                    </div>
                    <input id="addBarcodeInput" type="text" name="barcode" placeholder="Otomatis terisi saat pilih kategori..." required class="sk-input px-3.5 py-2 font-mono text-sm">
                    <p class="mt-1 text-[11px] text-[#475569]">Autofill berurutan sesuai kode kategori (mis. <span class="font-mono font-semibold">MK-003</span>).</p>
                </div>
                <div>
                    <label for="addHppInput" class="sk-label">HPP (Rp) *</label>
                    <input id="addHppInput" type="number" name="buy_price" placeholder="0" min="0" required class="sk-input px-3.5 py-2 text-sm">
                </div>
                <div>
                    <label for="addSellPriceInput" class="sk-label">Harga Jual (Rp) *</label>
                    <input id="addSellPriceInput" type="number" name="sell_price" placeholder="0" min="0" required class="sk-input px-3.5 py-2 text-sm">
                </div>
                <div>
                    <label for="addStockInput" class="sk-label">Jumlah Stok</label>
                    <input id="addStockInput" type="number" name="stock" value="0" min="0" placeholder="0" class="sk-input px-3.5 py-2 text-sm">
                    <p class="mt-1 text-[11px] text-[#475569]">Isi berapa banyak stok produk yang ditambahkan.</p>
                </div>
                <div class="grid grid-cols-2 gap-3 sm:col-span-2">
                    <div>
                        <label for="addMinStockInput" class="sk-label">Min Stok *</label>
                        <input id="addMinStockInput" type="number" name="min_stock" value="5" min="0" required class="sk-input px-3.5 py-2 text-sm">
                    </div>
                    <div>
                        <label for="addUnitInput" class="sk-label">Satuan *</label>
                        <input id="addUnitInput" type="text" name="unit" value="pcs" placeholder="pcs / btl / bks" required class="sk-input px-3.5 py-2 text-sm">
                    </div>
                </div>
            </div>

            <div class="flex justify-end gap-2.5 pt-3 border-t border-[#E2E8F0]">
                <button type="button" id="cancelAddProductBtn" class="sk-btn-ghost px-4 py-2 text-sm">Batal</button>
                <button type="submit" class="sk-btn-primary px-5 py-2 text-sm">Simpan Produk</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const modal = document.getElementById('addProductModal');
    const openBtn = document.getElementById('openAddProductBtn');
    const closeBtn = document.getElementById('closeAddProductBtn');
    const cancelBtn = document.getElementById('cancelAddProductBtn');
    const categorySelect = document.getElementById('addCategorySelect');
    const nameInput = document.getElementById('addProductNameInput');
    const barcodeInput = document.getElementById('addBarcodeInput');
    const autoBtn = document.getElementById('autoGenerateBarcodeBtn');
    const nextBarcodeMap = @json($nextBarcodesByCategory);
    const defaultNextBarcode = @json($defaultNextBarcode);
    let lastAutoBarcode = '';

    function applyBarcodeAutofill(force = false) {
        if (!barcodeInput || !categorySelect) return;
        const catId = categorySelect.value;
        const current = barcodeInput.value.trim();

        if (!catId) {
            if (force) {
                barcodeInput.value = defaultNextBarcode;
                lastAutoBarcode = defaultNextBarcode;
            } else if (current === lastAutoBarcode) {
                barcodeInput.value = '';
                lastAutoBarcode = '';
            }
            return;
        }

        const suggested = nextBarcodeMap[catId] || defaultNextBarcode;
        if (force || current === '' || current === lastAutoBarcode) {
            barcodeInput.value = suggested;
            lastAutoBarcode = suggested;
        }
    }

    categorySelect?.addEventListener('change', () => applyBarcodeAutofill(false));
    nameInput?.addEventListener('input', () => {
        if (categorySelect?.value && barcodeInput?.value.trim() === '') {
            applyBarcodeAutofill(false);
        }
    });
    autoBtn?.addEventListener('click', () => applyBarcodeAutofill(true));

    function openModal() {
        if (!modal) return;
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        applyBarcodeAutofill(false);
        setTimeout(() => categorySelect?.focus(), 40);
    }

    function closeModal() {
        if (!modal) return;
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    openBtn?.addEventListener('click', openModal);
    closeBtn?.addEventListener('click', closeModal);
    cancelBtn?.addEventListener('click', closeModal);
    modal?.addEventListener('click', function (e) {
        if (e.target === modal) closeModal();
    });
})();
</script>
@endpush