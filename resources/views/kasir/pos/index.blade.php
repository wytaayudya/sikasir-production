@extends('layouts.app')

@section('title', 'Kasir (POS)')
@section('heading', 'Kasir (Point of Sale)')

@section('header_actions')
    <!-- Tombol Status Shift -->
    <a href="{{ route('shifts.index') }}"
       class="{{ $activeShift ? 'sk-badge-amber px-3 py-1.5 text-xs hover:brightness-95 transition' : 'sk-btn-ghost px-3 py-1.5 text-xs' }}">
        <span class="w-2 h-2 rounded-full {{ $activeShift ? 'bg-emerald-500' : 'bg-rose-500' }}"></span>
        <span>{{ $activeShift ? 'Shift Aktif · Tutup Kasir' : 'Shift Belum Dibuka' }}</span>
    </a>

    <!-- Tombol Transaksi Hold Ringkas -->
    <button type="button" id="openHoldModalBtn"
            class="px-3 py-1.5 text-xs transition {{ $heldTransactions->isNotEmpty() ? 'sk-badge-amber hover:brightness-95' : 'sk-btn-ghost' }}">
        <svg class="w-3.5 h-3.5 text-[#D97706]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M10 9v6m4-6v6m7-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>
        <span>Transaksi Hold</span>
        <span class="px-1.5 py-0.5 rounded-full text-[10px] font-extrabold sk-num {{ $heldTransactions->isNotEmpty() ? 'bg-[#1E2433] text-[#FEF3C7]' : 'bg-[#E2E8F0] text-[#475569]' }}">
            {{ $heldTransactions->count() }}
        </span>
    </button>

    <!-- Tombol Transaksi Terakhir -->
    <button type="button" id="openRecentModalBtn" class="sk-btn-ghost px-3 py-1.5 text-xs">
        <svg class="w-3.5 h-3.5 text-[#475569]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
        </svg>
        <span>Riwayat ({{ $recentTransactions->count() }})</span>
    </button>
@endsection

@section('content')
@php
    $subtotal = 0;
    $totalQty = 0;
    foreach ($cart as $item) {
        $subtotal += $item['sell_price'] * $item['qty'];
        $totalQty += $item['qty'];
    }
@endphp

@if(! $activeShift)
    <div class="mb-5 sk-card border-2 border-[#F59E0B] bg-gradient-to-r from-[#1E2433] to-[#2B344B] text-white p-5 sm:p-6">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="space-y-1.5">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-[#F59E0B]/20 border border-[#FCD34D]/50 text-[#FCD34D] text-[11px] font-bold uppercase tracking-wider">
                    Kasir Belum Dibuka
                </span>
                <h2 class="text-lg font-extrabold tracking-tight text-white">Buka Kasir Terlebih Dahulu untuk Memulai POS</h2>
                <p class="text-xs sm:text-sm text-slate-300 max-w-2xl">
                    Anda tidak dapat melakukan transaksi POS sebelum membuka kasir. Masukkan modal kas awal di bawah ini, lalu klik <span class="font-bold text-[#FCD34D]">Buka Kasir</span>. Setelah selesai bertugas, wajib lakukan <span class="font-bold text-[#FCD34D]">Tutup Kasir</span> sebelum keluar.
                </p>
            </div>
            <form method="POST" action="{{ route('shifts.open') }}" class="flex flex-wrap sm:flex-nowrap items-end gap-2.5 shrink-0">
                @csrf
                <input type="hidden" name="redirect_to" value="pos">
                <div>
                    <label for="posOpeningCashInput" class="block text-[11px] font-bold text-[#FCD34D] mb-1">Modal Kas Awal (Rp)</label>
                    <input type="number" id="posOpeningCashInput" name="opening_cash" value="200000" min="0" required
                           class="rounded-xl border border-white/25 bg-white text-[#1E2433] px-3.5 py-2 text-sm font-extrabold sk-num w-44 focus:outline-none focus:ring-2 focus:ring-[#F59E0B]">
                </div>
                <button type="submit" class="sk-btn-primary px-5 py-2.5 text-sm whitespace-nowrap">
                    Buka Kasir
                </button>
            </form>
        </div>
    </div>
@endif

<div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start {{ ! $activeShift ? 'opacity-50 pointer-events-none select-none' : '' }}"
     aria-disabled="{{ $activeShift ? 'false' : 'true' }}">
    <!-- Area Tengah: Scan Barcode, Pencarian & Grid Produk -->
    <div class="lg:col-span-7 xl:col-span-8 space-y-4">
        <!-- Toolbar Scan & Cari -->
        <div class="sk-card p-4 space-y-3">
            <div class="grid grid-cols-1 md:grid-cols-12 gap-2.5">
                <!-- Scan Barcode -->
                <form method="POST" action="{{ route('pos.cart.add') }}" class="md:col-span-7 flex gap-2">
                    @csrf
                    <div class="relative flex-1">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-[#475569]">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 7V5a2 2 0 012-2h2m10 0h2a2 2 0 012 2v2m0 10v2a2 2 0 01-2 2h-2M7 21H5a2 2 0 01-2-2v-2M7 8v8m3-8v8m4-8v8m3-8v8"/>
                            </svg>
                        </span>
                        <input type="text" name="barcode" {{ $activeShift ? 'autofocus' : '' }} @disabled(! $activeShift)
                               placeholder="Scan atau ketik barcode lalu tekan Enter..."
                               class="sk-input pl-9 pr-3 py-2 text-sm disabled:bg-slate-100">
                    </div>
                    <input type="number" name="qty" value="1" min="1" @disabled(! $activeShift)
                           class="sk-input w-16 px-2 py-2 text-sm text-center font-bold disabled:bg-slate-100">
                    <button type="submit" @disabled(! $activeShift) class="sk-btn-secondary px-4 py-2 text-sm shrink-0 disabled:opacity-50">
                        Tambah
                    </button>
                </form>

                <!-- Filter Nama/Barcode Cepat -->
                <div class="md:col-span-5 relative">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-[#475569]">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/>
                        </svg>
                    </span>
                    <input type="text" id="productFilterInput" value="{{ $search }}"
                           placeholder="Filter cepat nama atau barcode..."
                           class="sk-input pl-9 pr-3 py-2 text-sm">
                </div>
            </div>

            <!-- Filter Kategori -->
            <div class="flex items-center gap-1.5 overflow-x-auto pb-0.5">
                <button type="button" data-category="all"
                        class="category-pill px-3 py-1 rounded-full text-xs font-bold bg-[#1E2433] text-[#FEF3C7] border border-[#1E2433] shrink-0 transition shadow-sm">
                    Semua ({{ $products->count() }})
                </button>
                @foreach($categories as $cat)
                    <button type="button" data-category="{{ $cat->id }}"
                            class="category-pill px-3 py-1 rounded-full text-xs font-semibold bg-[#F1F5F9] text-[#475569] border border-[#E2E8F0] hover:border-[#CBD5E1] shrink-0 transition">
                        {{ $cat->name }}
                    </button>
                @endforeach
            </div>
        </div>

        <!-- Grid Produk Ringkas (Seluruh Kartu Dapat Diklik) -->
        <div class="sk-card p-4">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-sm font-extrabold text-[#1E2433]">Katalog Produk</h2>
                <span class="text-xs font-medium text-[#475569]">Klik kartu produk untuk langsung masuk keranjang</span>
            </div>

            <div id="productGrid" class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-4 gap-3 max-h-[calc(100vh-280px)] overflow-y-auto p-0.5">
                @forelse($products as $product)
                    <form method="POST" action="{{ route('pos.cart.add') }}"
                          class="product-card"
                          data-name="{{ strtolower($product->name) }}"
                          data-barcode="{{ strtolower($product->barcode) }}"
                          data-category="{{ $product->category_id ?? 'none' }}">
                        @csrf
                        <input type="hidden" name="product_id" value="{{ $product->id }}">
                        <input type="hidden" name="qty" value="1">
                        <button type="submit" @disabled(! $activeShift || $product->stock <= 0)
                                class="sk-card-interactive w-full h-full text-left p-3 flex flex-col justify-between gap-2 disabled:opacity-50 disabled:cursor-not-allowed">
                            <div>
                                <div class="flex items-center justify-between gap-1.5 mb-1.5">
                                    <span class="text-[10px] font-bold uppercase tracking-wide text-[#475569] truncate">
                                        {{ $product->category?->name ?? 'Umum' }}
                                    </span>
                                    <span class="px-1.5 py-0.5 text-[10px] sk-num shrink-0 {{ $product->stock <= 0 ? 'rounded-full bg-rose-100 border border-rose-300 text-rose-800 font-bold' : ($product->stock <= $product->min_stock ? 'sk-badge-amber' : 'sk-badge-slate') }}">
                                        {{ $product->stock <= 0 ? 'Habis' : $product->stock.' '.$product->unit }}
                                    </span>
                                </div>
                                <div class="font-bold text-xs sm:text-sm text-[#1E2433] leading-snug line-clamp-2">
                                    {{ $product->name }}
                                </div>
                                <div class="font-mono text-[10px] text-[#475569] mt-0.5 truncate">{{ $product->barcode }}</div>
                            </div>

                            <div class="pt-1.5 border-t border-[#E2E8F0] flex items-center justify-between">
                                <span class="text-sm font-extrabold text-[#1E2433] sk-num">
                                    Rp {{ number_format($product->sell_price, 0, ',', '.') }}
                                </span>
                                <span class="w-6 h-6 rounded-lg bg-[#FEF3C7] border border-[#FCD34D] text-[#1E2433] flex items-center justify-center text-xs font-extrabold shadow-sm">+</span>
                            </div>
                        </button>
                    </form>
                @empty
                    <div class="col-span-full text-center py-10 text-sm text-[#475569]">Produk tidak ditemukan.</div>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Panel Kanan: Khusus Keranjang Belanja & Ringkasan Total -->
    <div class="lg:col-span-5 xl:col-span-4 lg:sticky lg:top-4">
        <div class="sk-card overflow-hidden flex flex-col">
            <div class="px-4 py-3.5 border-b border-[#E2E8F0] flex items-center justify-between bg-[#F8FAFC]">
                <div class="flex items-center gap-2">
                    <h2 class="font-extrabold text-[#1E2433] text-sm">Keranjang Belanja</h2>
                    <span class="sk-badge-amber px-2 py-0.5 text-xs sk-num">
                        {{ $totalQty }} item
                    </span>
                </div>
                @if(!empty($cart))
                    <form method="POST" action="{{ route('pos.cart.clear') }}">
                        @csrf
                        <button type="submit" class="text-xs font-bold text-rose-600 hover:underline">Kosongkan</button>
                    </form>
                @endif
            </div>

            <!-- Daftar Item Keranjang -->
            <div class="p-4 flex-1">
                @if(empty($cart))
                    <div class="py-12 text-center space-y-2">
                        <div class="mx-auto w-11 h-11 rounded-2xl bg-[#F1F5F9] border border-[#E2E8F0] text-[#475569] flex items-center justify-center shadow-inner">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 00-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 00-16.536-1.84M7.5 14.25L5.106 5.272M6 20.25a.75.75 0 11-1.5 0 .75.75 0 011.5 0zm12.75 0a.75.75 0 11-1.5 0 .75.75 0 011.5 0z"/>
                            </svg>
                        </div>
                        <div class="text-sm font-bold text-[#1E2433]">Keranjang masih kosong</div>
                        <p class="text-xs text-[#475569]">Scan barcode atau klik produk di daftar.</p>
                    </div>
                @else
                    <div class="divide-y divide-[#E2E8F0] max-h-[360px] overflow-y-auto pr-1">
                        @foreach($cart as $item)
                            <div class="py-3 flex items-center justify-between gap-2.5">
                                <div class="min-w-0 flex-1">
                                    <div class="font-bold text-sm text-[#1E2433] truncate">{{ $item['name'] }}</div>
                                    <div class="text-xs text-[#475569] sk-num">
                                        Rp {{ number_format($item['sell_price'], 0, ',', '.') }} / pcs
                                    </div>
                                </div>

                                <div class="flex items-center gap-1 shrink-0">
                                    <form method="POST" action="{{ route('pos.cart.update') }}">
                                        @csrf
                                        <input type="hidden" name="product_id" value="{{ $item['product_id'] }}">
                                        <input type="hidden" name="qty" value="{{ max(0, $item['qty'] - 1) }}">
                                        <button type="submit" class="sk-btn-ghost w-7 h-7 text-xs">−</button>
                                    </form>
                                    <span class="w-8 text-center text-sm font-extrabold text-[#1E2433] sk-num">{{ $item['qty'] }}</span>
                                    <form method="POST" action="{{ route('pos.cart.update') }}">
                                        @csrf
                                        <input type="hidden" name="product_id" value="{{ $item['product_id'] }}">
                                        <input type="hidden" name="qty" value="{{ min($item['stock'], $item['qty'] + 1) }}">
                                        <button type="submit" @disabled($item['qty'] >= $item['stock'])
                                                class="sk-btn-ghost w-7 h-7 disabled:opacity-40 text-xs">+</button>
                                    </form>
                                </div>

                                <div class="w-24 text-right shrink-0">
                                    <div class="text-sm font-extrabold text-[#1E2433] sk-num">
                                        Rp {{ number_format($item['sell_price'] * $item['qty'], 0, ',', '.') }}
                                    </div>
                                    <form method="POST" action="{{ route('pos.cart.remove') }}">
                                        @csrf
                                        <input type="hidden" name="product_id" value="{{ $item['product_id'] }}">
                                        <button type="submit" class="text-[11px] font-semibold text-rose-600 hover:underline">Hapus</button>
                                    </form>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <!-- Footer Ringkasan & Aksi Utama -->
            <div class="p-4 bg-[#F8FAFC] border-t border-[#E2E8F0] space-y-3">
                <div class="flex justify-between text-xs text-[#475569] font-semibold">
                    <span>Subtotal ({{ $totalQty }} item)</span>
                    <span class="font-bold text-[#1E2433] sk-num" id="cartSubtotal" data-subtotal="{{ $subtotal }}">
                        Rp {{ number_format($subtotal, 0, ',', '.') }}
                    </span>
                </div>

                <div class="sk-banner-dark flex justify-between items-center rounded-xl text-white px-4 py-3">
                    <span class="text-xs font-bold uppercase tracking-wider text-[#FCD34D]">Total Bayar</span>
                    <span class="text-xl font-extrabold sk-num">Rp {{ number_format($subtotal, 0, ',', '.') }}</span>
                </div>

                <div class="grid grid-cols-5 gap-2.5 pt-1">
                    <form method="POST" action="{{ route('pos.checkout') }}" class="col-span-2">
                        @csrf
                        <input type="hidden" name="action" value="hold">
                        <button type="submit" @disabled(! $activeShift || empty($cart))
                                class="sk-btn-secondary w-full py-2.5 px-3 text-sm">
                            Hold
                        </button>
                    </form>

                    <button type="button" id="openPaymentModalBtn" @disabled(! $activeShift || empty($cart))
                            class="sk-btn-primary col-span-3 py-2.5 px-4 text-sm">
                        Proses Bayar
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- MODAL PEMBAYARAN (Backdrop Blur di Tengah Layar) -->
<div id="paymentModal"
     class="sk-modal-backdrop fixed inset-0 z-50 hidden items-center justify-center p-4">
    <div class="sk-modal-panel w-full max-w-lg">
        <div class="px-5 py-4 border-b border-[#E2E8F0] flex items-center justify-between bg-[#F8FAFC]">
            <div>
                <h3 class="font-extrabold text-base text-[#1E2433]">Proses Pembayaran</h3>
                <p class="text-xs text-[#475569] font-medium">{{ $totalQty }} item dalam keranjang</p>
            </div>
            <button type="button" data-close-modal="paymentModal"
                    class="sk-btn-ghost w-8 h-8 text-sm">✕</button>
        </div>

        <form method="POST" action="{{ route('pos.checkout') }}" class="p-5 space-y-4" id="paymentModalForm">
            @csrf
            <input type="hidden" name="action" value="pay">
            <input type="hidden" name="payment_method" id="paymentMethodInput" value="tunai">

            <!-- Ringkasan Total & Diskon -->
            <div class="sk-banner-dark rounded-xl text-white p-4 flex items-center justify-between">
                <div>
                    <div class="text-[11px] uppercase tracking-wider text-[#FCD34D] font-bold">Total Tagihan</div>
                    <div class="text-2xl font-extrabold sk-num mt-0.5" id="modalTotalDisplay">
                        Rp {{ number_format($subtotal, 0, ',', '.') }}
                    </div>
                </div>
                <div class="w-36">
                    <label class="block text-[11px] font-semibold text-slate-200 mb-1">Diskon (Rp)</label>
                    <input type="number" name="discount" id="modalDiscountInput" value="0" min="0"
                           class="w-full rounded-lg border border-white/25 bg-white/10 px-2.5 py-1.5 text-sm font-bold text-white sk-num focus:outline-none focus:ring-2 focus:ring-[#F59E0B]">
                </div>
            </div>

            <!-- Pilihan Metode Bayar -->
            <div>
                <label class="sk-label">Metode Pembayaran</label>
                <div class="grid grid-cols-2 gap-2.5">
                    <button type="button" data-method="tunai"
                            class="method-tab py-2.5 rounded-xl border-2 border-[#F59E0B] bg-[#FEF3C7] text-[#1E2433] font-extrabold text-sm shadow-sm transition">
                        Tunai
                    </button>
                    <button type="button" data-method="qris"
                            class="method-tab py-2.5 rounded-xl border-2 border-[#CBD5E1] bg-white text-[#475569] font-bold text-sm hover:border-[#475569] transition">
                        QRIS
                    </button>
                </div>
            </div>

            <!-- Form Tunai -->
            <div id="modalTunaiSection" class="space-y-3">
                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label for="modalPaidInput" class="text-xs font-bold text-[#1E2433]">Uang Bayar (Tunai)</label>
                        <button type="button" id="modalExactCashBtn" class="sk-badge-amber px-2.5 py-0.5 text-xs hover:brightness-95 transition">
                            Uang Pas
                        </button>
                    </div>
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-sm font-bold text-[#475569]">Rp</span>
                        <input type="number" name="paid_amount" id="modalPaidInput" min="0" placeholder="0"
                               class="sk-input pl-10 pr-3.5 py-2.5 text-xl font-extrabold">
                    </div>

                    <div class="grid grid-cols-4 gap-2 mt-2">
                        <button type="button" data-cash="10000" class="modal-quick-cash sk-btn-ghost py-1.5 text-xs sk-num">10.000</button>
                        <button type="button" data-cash="20000" class="modal-quick-cash sk-btn-ghost py-1.5 text-xs sk-num">20.000</button>
                        <button type="button" data-cash="50000" class="modal-quick-cash sk-btn-ghost py-1.5 text-xs sk-num">50.000</button>
                        <button type="button" data-cash="100000" class="modal-quick-cash sk-btn-ghost py-1.5 text-xs sk-num">100.000</button>
                    </div>
                </div>

                <div id="modalChangeBox" class="flex items-center justify-between rounded-xl px-4 py-3 border bg-[#F8FAFC] border-[#CBD5E1]">
                    <span id="modalChangeLabel" class="text-xs font-bold text-[#475569]">Kembalian</span>
                    <span id="modalChangeDisplay" class="text-xl font-extrabold sk-num text-[#1E2433]">Rp 0</span>
                </div>
            </div>

            <!-- Status tracking QRIS -->
            <div id="modalQrisSection" class="hidden rounded-xl border border-[#CBD5E1] bg-[#F8FAFC] p-4 text-center space-y-2.5">
                <div class="text-xs font-bold text-[#1E2433]">QRIS Midtrans Sandbox</div>
                <div id="qrisTracking" class="hidden space-y-3">
                    <div class="mx-auto w-52 h-52 bg-white p-2 rounded-xl border border-[#CBD5E1] flex items-center justify-center shadow-sm">
                        <img id="qrisImage" alt="QR pembayaran" class="max-w-full max-h-full">
                    </div>
                    <div class="text-xs text-[#475569]">Nominal: <strong id="qrisAmount" class="text-[#1E2433]"></strong></div>
                    <div id="qrisStatus" role="status" aria-live="polite" class="font-bold text-sm text-amber-700">Menunggu pembayaran...</div>
                    <div id="qrisCountdown" class="text-xs text-[#475569]"></div>
                    <div id="qrisFeedback" role="alert" class="hidden text-xs text-rose-700"></div>
                    <div id="qrisPendingActions" class="grid grid-cols-2 gap-2">
                        <button type="button" id="cancelQrisBtn" class="sk-btn-ghost py-2 text-xs">Batal</button>
                        <button type="button" id="checkQrisBtn" class="sk-btn-secondary py-2 text-xs">Cek status</button>
                    </div>
                    <button type="button" id="retryQrisBtn" class="hidden sk-btn-primary w-full py-2 text-xs">Buat QR baru</button>
                </div>
                <p id="qrisIntro" class="text-xs text-[#475569]">QR akan dibuat setelah tombol konfirmasi ditekan.</p>
            </div>

            <div>
                <label class="sk-label">Catatan (opsional)</label>
                <input type="text" name="customer_note" placeholder="Contoh: Pelanggan / catatan struk..."
                       class="sk-input px-3 py-2 text-sm">
            </div>

            <div class="grid grid-cols-2 gap-2.5 pt-2">
                <button type="button" data-close-modal="paymentModal" class="sk-btn-ghost py-2.5 px-4 text-sm">
                    Tutup
                </button>
                <button type="submit" id="submitPaymentBtn" class="sk-btn-primary py-2.5 px-4 text-sm">
                    Konfirmasi &amp; Bayar
                </button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL TRANSAKSI HOLD -->
<div id="holdModal"
     class="sk-modal-backdrop fixed inset-0 z-50 hidden items-center justify-center p-4">
    <div class="sk-modal-panel w-full max-w-lg">
        <div class="px-5 py-4 border-b border-[#E2E8F0] flex items-center justify-between bg-[#F8FAFC]">
            <h3 class="font-extrabold text-base text-[#1E2433]">Daftar Transaksi Hold ({{ $heldTransactions->count() }})</h3>
            <button type="button" data-close-modal="holdModal" class="sk-btn-ghost w-8 h-8 text-sm">✕</button>
        </div>
        <div class="p-5 max-h-[60vh] overflow-y-auto space-y-2.5">
            @forelse($heldTransactions as $hold)
                <div class="flex items-center justify-between border border-[#FCD34D] bg-[#FEF3C7]/60 rounded-xl px-3.5 py-2.5 text-sm shadow-sm">
                    <div>
                        <div class="font-mono font-bold text-[#1E2433] text-xs">{{ $hold->invoice_number }}</div>
                        <div class="text-xs text-[#475569] sk-num mt-0.5 font-medium">
                            {{ $hold->items->sum('qty') }} item · Rp {{ number_format($hold->total_amount, 0, ',', '.') }}
                        </div>
                        @if($hold->customer_note)
                            <div class="text-xs text-[#475569]">{{ $hold->customer_note }}</div>
                        @endif
                    </div>
                    <div class="flex items-center gap-1.5">
                        <form method="POST" action="{{ route('pos.hold.resume', $hold) }}">
                            @csrf
                            <button type="submit" class="sk-btn-secondary px-3 py-1.5 text-xs">Lanjutkan</button>
                        </form>
                        <form method="POST" action="{{ route('pos.hold.cancel', $hold) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-rose-100 border border-rose-300 text-rose-800 text-xs font-bold">Batal</button>
                        </form>
                    </div>
                </div>
            @empty
                <p class="text-sm text-[#475569] text-center py-6">Tidak ada transaksi yang sedang di-hold.</p>
            @endforelse
        </div>
    </div>
</div>

<!-- MODAL RIWAYAT TRANSAKSI TERAKHIR -->
<div id="recentModal"
     class="sk-modal-backdrop fixed inset-0 z-50 hidden items-center justify-center p-4">
    <div class="sk-modal-panel w-full max-w-md">
        <div class="px-5 py-4 border-b border-[#E2E8F0] flex items-center justify-between bg-[#F8FAFC]">
            <h3 class="font-extrabold text-base text-[#1E2433]">Transaksi Terakhir</h3>
            <button type="button" data-close-modal="recentModal" class="sk-btn-ghost w-8 h-8 text-sm">✕</button>
        </div>
        <div class="p-5 divide-y divide-[#E2E8F0]">
            @forelse($recentTransactions as $trx)
                <div class="py-2.5 flex items-center justify-between text-xs">
                    <div>
                        <a href="{{ route('pos.receipt', $trx) }}" class="font-mono font-bold text-[#1E2433] underline decoration-[#F59E0B] decoration-2 hover:text-[#475569]">{{ $trx->invoice_number }}</a>
                        <div class="text-[#475569] sk-num">{{ $trx->paid_at?->format('d/m H:i') }} · {{ strtoupper($trx->payment_method) }}</div>
                    </div>
                    <span class="font-extrabold text-[#1E2433] sk-num">Rp {{ number_format($trx->total_amount, 0, ',', '.') }}</span>
                </div>
            @empty
                <p class="text-sm text-[#475569] text-center py-6">Belum ada transaksi selesai.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const filterInput = document.getElementById('productFilterInput');
    const categoryPills = document.querySelectorAll('.category-pill');
    const productCards = document.querySelectorAll('.product-card');
    let activeCategory = 'all';

    function applyProductFilter() {
        const query = (filterInput?.value || '').trim().toLowerCase();
        productCards.forEach((card) => {
            const matchText = card.dataset.name.includes(query) || card.dataset.barcode.includes(query);
            const matchCat = activeCategory === 'all' || card.dataset.category === activeCategory;
            card.classList.toggle('hidden', !(matchText && matchCat));
        });
    }

    if (filterInput) {
        filterInput.addEventListener('input', applyProductFilter);
    }

    categoryPills.forEach((pill) => {
        pill.addEventListener('click', function () {
            activeCategory = pill.dataset.category;
            categoryPills.forEach((p) => {
                p.className = 'category-pill px-3 py-1 rounded-full text-xs font-semibold bg-[#F1F5F9] text-[#475569] border border-[#E2E8F0] hover:border-[#CBD5E1] shrink-0 transition';
            });
            pill.className = 'category-pill px-3 py-1 rounded-full text-xs font-bold bg-[#1E2433] text-[#FEF3C7] border border-[#1E2433] shrink-0 transition shadow-sm';
            applyProductFilter();
        });
    });

    function openModal(id) {
        const el = document.getElementById(id);
        if (!el) return;
        el.classList.remove('hidden');
        el.classList.add('flex');
    }

    function closeModal(id) {
        const el = document.getElementById(id);
        if (!el) return;
        el.classList.add('hidden');
        el.classList.remove('flex');
    }

    document.getElementById('openHoldModalBtn')?.addEventListener('click', () => openModal('holdModal'));
    document.getElementById('openRecentModalBtn')?.addEventListener('click', () => openModal('recentModal'));

    document.querySelectorAll('[data-close-modal]').forEach((btn) => {
        btn.addEventListener('click', () => closeModal(btn.dataset.closeModal));
    });

    ['paymentModal', 'holdModal', 'recentModal'].forEach((id) => {
        const modal = document.getElementById(id);
        modal?.addEventListener('click', function (e) {
            if (e.target === modal) closeModal(id);
        });
    });

    const openPayBtn = document.getElementById('openPaymentModalBtn');
    const subtotalEl = document.getElementById('cartSubtotal');
    const subtotal = parseInt(subtotalEl?.dataset.subtotal || '0', 10);
    const discountInput = document.getElementById('modalDiscountInput');
    const paidInput = document.getElementById('modalPaidInput');
    const totalDisplay = document.getElementById('modalTotalDisplay');
    const changeBox = document.getElementById('modalChangeBox');
    const changeLabel = document.getElementById('modalChangeLabel');
    const changeDisplay = document.getElementById('modalChangeDisplay');
    const methodInput = document.getElementById('paymentMethodInput');
    const methodTabs = document.querySelectorAll('.method-tab');
    const tunaiSection = document.getElementById('modalTunaiSection');
    const qrisSection = document.getElementById('modalQrisSection');

    const fmt = (n) => 'Rp ' + Math.max(0, n).toLocaleString('id-ID');

    function getTotal() {
        const discount = Math.max(0, parseInt(discountInput?.value || '0', 10));
        return Math.max(0, subtotal - discount);
    }

    function recalcModal() {
        const total = getTotal();
        if (totalDisplay) totalDisplay.textContent = fmt(total);

        const raw = (paidInput?.value || '').trim();
        if (raw === '') {
            changeBox.className = 'flex items-center justify-between rounded-xl px-4 py-3 border bg-[#F8FAFC] border-[#CBD5E1]';
            changeLabel.className = 'text-xs font-bold text-[#475569]';
            changeDisplay.className = 'text-xl font-extrabold sk-num text-[#1E2433]';
            changeLabel.textContent = 'Kembalian';
            changeDisplay.textContent = 'Rp 0';
            return;
        }

        const paid = Math.max(0, parseInt(raw, 10) || 0);
        const diff = paid - total;

        if (diff < 0) {
            changeBox.className = 'flex items-center justify-between rounded-xl px-4 py-3 border bg-rose-50 border-rose-300';
            changeLabel.className = 'text-xs font-bold text-rose-800';
            changeDisplay.className = 'text-xl font-extrabold sk-num text-rose-800';
            changeLabel.textContent = 'Kurang';
            changeDisplay.textContent = fmt(Math.abs(diff));
        } else {
            changeBox.className = 'flex items-center justify-between rounded-xl px-4 py-3 border bg-[#FEF3C7] border-[#FCD34D]';
            changeLabel.className = 'text-xs font-bold text-[#1E2433]';
            changeDisplay.className = 'text-xl font-extrabold sk-num text-[#1E2433]';
            changeLabel.textContent = 'Kembalian';
            changeDisplay.textContent = fmt(diff);
        }
    }

    openPayBtn?.addEventListener('click', function () {
        openModal('paymentModal');
        recalcModal();
        setTimeout(() => paidInput?.focus(), 50);
    });

    methodTabs.forEach((tab) => {
        tab.addEventListener('click', function () {
            const method = tab.dataset.method;
            methodInput.value = method;
            methodTabs.forEach((t) => {
                t.className = 'method-tab py-2.5 rounded-xl border-2 border-[#CBD5E1] bg-white text-[#475569] font-bold text-sm hover:border-[#475569] transition';
            });
            tab.className = 'method-tab py-2.5 rounded-xl border-2 border-[#F59E0B] bg-[#FEF3C7] text-[#1E2433] font-extrabold text-sm shadow-sm transition';

            if (method === 'qris') {
                tunaiSection.classList.add('hidden');
                qrisSection.classList.remove('hidden');
            } else {
                tunaiSection.classList.remove('hidden');
                qrisSection.classList.add('hidden');
            }
        });
    });

    document.getElementById('modalExactCashBtn')?.addEventListener('click', function () {
        paidInput.value = getTotal();
        recalcModal();
    });

    document.querySelectorAll('.modal-quick-cash').forEach((btn) => {
        btn.addEventListener('click', function () {
            paidInput.value = btn.dataset.cash;
            recalcModal();
        });
    });

    discountInput?.addEventListener('input', recalcModal);
    paidInput?.addEventListener('input', recalcModal);

    const paymentForm = document.getElementById('paymentModalForm');
    const submitPaymentBtn = document.getElementById('submitPaymentBtn');
    const qrisIntro = document.getElementById('qrisIntro');
    const qrisTracking = document.getElementById('qrisTracking');
    const qrisImage = document.getElementById('qrisImage');
    const qrisAmount = document.getElementById('qrisAmount');
    const qrisStatus = document.getElementById('qrisStatus');
    const qrisCountdown = document.getElementById('qrisCountdown');
    const qrisFeedback = document.getElementById('qrisFeedback');
    const qrisPendingActions = document.getElementById('qrisPendingActions');
    const retryQrisBtn = document.getElementById('retryQrisBtn');
    let activeQris = null;
    let pollTimer = null;
    let countdownTimer = null;
    let qrisRequestPending = false;

    function showQrisError(message) {
        qrisFeedback.textContent = message;
        qrisFeedback.classList.remove('hidden');
    }

    async function readJson(response) {
        const data = await response.json();
        if (!response.ok) throw new Error(data.message || 'Permintaan pembayaran gagal.');
        return data;
    }

    function stopQrisTimers() {
        if (pollTimer) window.clearInterval(pollTimer);
        if (countdownTimer) window.clearInterval(countdownTimer);
        pollTimer = null;
        countdownTimer = null;
    }

    function applyQrisStatus(data) {
        if (data.payment_status === 'paid') {
            stopQrisTimers();
            qrisStatus.textContent = 'Pembayaran lunas.';
            window.location.assign(data.receipt_url || activeQris.receipt_url);
            return;
        }

        if (data.payment_status === 'expired' || data.payment_status === 'cancelled') {
            stopQrisTimers();
            qrisStatus.textContent = data.payment_status === 'expired' ? 'QRIS kedaluwarsa.' : 'Pembayaran dibatalkan.';
            qrisStatus.className = 'font-bold text-sm text-rose-700';
            qrisCountdown.textContent = '';
            qrisPendingActions.classList.add('hidden');
            retryQrisBtn.classList.remove('hidden');
        }
    }

    async function pollQrisStatus() {
        if (!activeQris) return;
        try {
            const response = await fetch(activeQris.status_url, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            applyQrisStatus(await readJson(response));
        } catch (error) {
            showQrisError(error.message);
        }
    }

    function startQrisTracking(data) {
        const qrUrl = new URL(data.qris_url, window.location.origin);
        if (qrUrl.origin !== window.location.origin) {
            throw new Error('Gambar QR harus dimuat dari server SiKasir.');
        }

        stopQrisTimers();
        activeQris = data;
        qrisImage.src = qrUrl.toString();
        qrisAmount.textContent = fmt(data.total_amount);
        qrisIntro.classList.add('hidden');
        qrisTracking.classList.remove('hidden');
        qrisFeedback.classList.add('hidden');
        qrisStatus.textContent = 'Menunggu pembayaran...';
        qrisStatus.className = 'font-bold text-sm text-amber-700';
        qrisPendingActions.classList.remove('hidden');
        retryQrisBtn.classList.add('hidden');
        submitPaymentBtn.classList.add('hidden');
        discountInput.disabled = true;
        methodTabs.forEach((tab) => { tab.disabled = true; });

        const expiry = new Date(data.expires_at).getTime();
        const updateCountdown = () => {
            const seconds = Math.max(0, Math.floor((expiry - Date.now()) / 1000));
            const minutes = Math.floor(seconds / 60);
            qrisCountdown.textContent = `Berlaku ${minutes}:${String(seconds % 60).padStart(2, '0')}`;
        };
        updateCountdown();
        countdownTimer = window.setInterval(updateCountdown, 1000);
        pollTimer = window.setInterval(pollQrisStatus, 3000);
        pollQrisStatus();
    }

    paymentForm?.addEventListener('submit', async function (event) {
        if (methodInput.value !== 'qris') return;
        event.preventDefault();
        if (qrisRequestPending || activeQris) return;

        qrisRequestPending = true;
        submitPaymentBtn.disabled = true;
        submitPaymentBtn.textContent = 'Membuat QR...';
        qrisFeedback.classList.add('hidden');
        try {
            const response = await fetch(paymentForm.action, {
                method: 'POST',
                body: new FormData(paymentForm),
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            startQrisTracking(await readJson(response));
        } catch (error) {
            showQrisError(error.message);
        } finally {
            qrisRequestPending = false;
            submitPaymentBtn.disabled = false;
            submitPaymentBtn.textContent = 'Konfirmasi & Bayar';
        }
    });

    document.getElementById('checkQrisBtn')?.addEventListener('click', async function () {
        if (!activeQris) return;
        try {
            const response = await fetch(activeQris.check_url, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                }
            });
            applyQrisStatus(await readJson(response));
        } catch (error) {
            showQrisError(error.message);
        }
    });

    document.getElementById('cancelQrisBtn')?.addEventListener('click', async function () {
        if (!activeQris) {
            closeModal('paymentModal');
            return;
        }
        try {
            const response = await fetch(activeQris.cancel_url, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                }
            });
            applyQrisStatus(await readJson(response));
        } catch (error) {
            showQrisError(error.message);
        }
    });

    retryQrisBtn?.addEventListener('click', function () {
        stopQrisTimers();
        activeQris = null;
        qrisImage.removeAttribute('src');
        qrisTracking.classList.add('hidden');
        qrisIntro.classList.remove('hidden');
        qrisFeedback.classList.add('hidden');
        retryQrisBtn.classList.add('hidden');
        submitPaymentBtn.classList.remove('hidden');
        discountInput.disabled = false;
        methodTabs.forEach((tab) => { tab.disabled = false; });
    });
})();
</script>
@endpush
