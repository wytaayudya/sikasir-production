@extends('layouts.app')

@section('title', 'Penerimaan Barang')
@section('heading', 'Purchase Order & Penerimaan Barang')

@section('content')
<div class="space-y-8">
    <!-- ========================================================= -->
    <!-- SECTION 1: FORM PENGAJUAN PURCHASE ORDER (PO) BARU        -->
    <!-- ========================================================= -->
    <section aria-labelledby="sectionCreatePoTitle" class="space-y-4">
        <div class="sk-banner-dark rounded-2xl p-5 text-white flex flex-wrap items-center justify-between gap-4">
            <div>
                <span class="sk-badge-amber px-2.5 py-0.5 text-[10px] uppercase tracking-wider mb-2">Langkah 1 · Pengajuan PO</span>
                <h2 id="sectionCreatePoTitle" class="text-lg sm:text-xl font-extrabold tracking-tight">Ajukan Purchase Order (PO) Baru</h2>
                <p class="text-xs text-slate-300 mt-0.5">
                    Pilih distributor, masukkan produk makanan/minuman ke draf PO, lalu simpan. PO berstatus <span class="font-bold text-[#FCD34D]">PENDING</span> siap dikirim via email atau disalin.
                </p>
            </div>
            <div class="px-4 py-2.5 rounded-xl bg-white/10 border border-white/15 text-right shrink-0">
                <div class="text-[11px] text-[#FCD34D] font-bold uppercase">Total Estimasi Draf</div>
                <div id="draftGrandTotalHeader" class="text-xl font-extrabold sk-num">Rp 0</div>
            </div>
        </div>

        <form method="POST" action="{{ route('receiving.po.store') }}" class="sk-card p-5 sm:p-6 space-y-5 text-sm" id="poForm">
            @csrf

            <!-- Pilihan Distributor & Catatan -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="poDistributorSelect" class="sk-label">Distributor Tujuan *</label>
                    <select id="poDistributorSelect" name="distributor_id" required class="sk-input px-3.5 py-2.5 text-sm font-semibold">
                        @foreach($distributors as $dist)
                            <option value="{{ $dist->id }}" @selected((string) ($selectedDistributorId ?? '') === (string) $dist->id)>
                                {{ $dist->name }}{{ $dist->email ? ' ('.$dist->email.')' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="poNotesInput" class="sk-label">Catatan Pengadaan (opsional)</label>
                    <input id="poNotesInput" type="text" name="notes" placeholder="Contoh: Mohon dikirim besok pagi pukul 09.00 WIB..."
                           class="sk-input px-3.5 py-2.5 text-sm">
                </div>
            </div>

            <!-- Baris Tambah Item ke Draf PO -->
            <div class="rounded-xl border border-[#E2E8F0] bg-[#F8FAFC] p-4 space-y-3">
                <div class="text-xs font-extrabold uppercase tracking-wider text-[#475569]">Tambah Item ke Draf PO</div>
                <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                    <div class="sm:col-span-7">
                        <label for="draftProductSelect" class="sk-label">Pilih Produk &amp; Barcode</label>
                        <select id="draftProductSelect" class="po-product-select sk-input px-3.5 py-2.5 text-sm bg-white">
                            @foreach($products as $p)
                                <option value="{{ $p->id }}"
                                        data-distributor-id="{{ $p->distributor_id ?? '' }}"
                                        data-barcode="{{ $p->barcode }}"
                                        data-name="{{ $p->name }}"
                                        data-category="{{ $p->category?->name ?? '-' }}"
                                        data-buy-price="{{ $p->buy_price }}"
                                        data-stock="{{ $p->stock }}"
                                        data-unit="{{ $p->unit }}">
                                    [{{ $p->barcode }}] {{ $p->name }} · Stok: {{ $p->stock }} {{ $p->unit }} (HPP: Rp {{ number_format($p->buy_price, 0, ',', '.') }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <label for="draftQtyInput" class="sk-label">Qty Pesan</label>
                        <input id="draftQtyInput" type="number" value="10" min="1"
                               class="sk-input px-3 py-2.5 text-sm font-bold text-center bg-white">
                    </div>
                    <div class="sm:col-span-3">
                        <button type="button" id="addDraftItemBtn" class="sk-btn-secondary w-full py-2.5 px-4 text-sm">
                            + Tambah ke Draf
                        </button>
                    </div>
                </div>
            </div>

            <!-- Tabel Draf Item PO sebelum Submit -->
            <div class="rounded-xl border border-[#CBD5E1] bg-white overflow-hidden shadow-sm">
                <div class="px-4 py-3 border-b border-[#E2E8F0] bg-[#F8FAFC] flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <h3 class="text-xs font-extrabold uppercase tracking-wider text-[#1E2433]">Draf Item Purchase Order</h3>
                        <span id="draftItemsCountBadge" class="sk-badge-slate px-2 py-0.5 text-[11px] sk-num">0 item</span>
                    </div>
                    <div class="text-xs font-bold text-[#475569] sk-num">
                        Estimasi Subtotal: <span id="draftSubtotalDisplay" class="text-sm font-extrabold text-[#1E2433]">Rp 0</span>
                    </div>
                </div>

                <div class="sk-table-wrap">
                    <table class="sk-table">
                        <thead class="sk-thead">
                        <tr>
                            <th class="py-2.5 px-4">Produk &amp; Barcode</th>
                            <th class="py-2.5 px-4 text-right">HPP Satuan</th>
                            <th class="py-2.5 px-4 text-center">Qty Pesan</th>
                            <th class="py-2.5 px-4 text-right">Subtotal</th>
                            <th class="py-2.5 px-4 text-right">Aksi</th>
                        </tr>
                        </thead>
                        <tbody id="poDraftBody" class="sk-tbody text-xs">
                        <tr id="poDraftEmptyRow">
                            <td colspan="5" class="py-6 text-center text-[#475569]">
                                Belum ada item di draf PO. Pilih produk di atas lalu klik <strong>+ Tambah ke Draf</strong>.
                            </td>
                        </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div id="poDraftError" class="hidden rounded-xl bg-rose-50 border border-rose-300 px-3.5 py-2.5 text-xs font-semibold text-rose-800">
                Tambahkan minimal satu produk ke dalam draf PO sebelum menyimpan.
            </div>

            <div class="pt-2 border-t border-[#E2E8F0] flex flex-wrap items-center justify-between gap-3">
                <span class="text-xs text-[#475569]">
                    PO baru tersimpan sebagai <strong>PENDING</strong> dan langsung muncul pada daftar di bawah.
                </span>
                <button type="submit" class="sk-btn-primary px-5 py-2.5 text-sm">
                    Buat PO (Status Pending)
                </button>
            </div>
        </form>
    </section>

    <!-- Pemisah Section yang Tegas -->
    <div class="border-t-2 border-dashed border-[#CBD5E1] pt-2"></div>

    <!-- ========================================================= -->
    <!-- SECTION 2: DAFTAR PURCHASE ORDER & PENERIMAAN BARANG      -->
    <!-- ========================================================= -->
    @php
        $totalPoCount = $purchaseOrders->count();
        $pendingPoCount = $purchaseOrders->whereIn('status', ['pending', 'approved'])->count();
        $receivedPoCount = $purchaseOrders->where('status', 'received')->count();
    @endphp
    <section aria-labelledby="sectionPoListTitle" class="space-y-4">
        <div class="sk-card p-5 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <span class="sk-badge-slate px-2.5 py-0.5 text-[10px] uppercase tracking-wider mb-1.5">Langkah 2 · Kirim &amp; Terima Barang</span>
                <h2 id="sectionPoListTitle" class="text-lg font-extrabold text-[#1E2433]">Daftar Purchase Order &amp; Penerimaan Barang</h2>
                <p class="text-xs text-[#475569] mt-0.5">Kirim email atau salin pesanan PO ke distributor, lalu konfirmasi penerimaan barang untuk menambah stok otomatis.</p>
            </div>

            <!-- Tab Filter Status PO -->
            <div class="inline-flex rounded-xl bg-[#F1F5F9] p-1 border border-[#CBD5E1] shrink-0 self-start md:self-auto" role="tablist" aria-label="Filter status Purchase Order">
                <button type="button" data-po-filter="all" role="tab" aria-selected="true"
                        class="po-status-tab px-3.5 py-1.5 rounded-lg text-xs font-extrabold bg-[#1E2433] text-[#FEF3C7] shadow-sm transition sk-num">
                    Semua ({{ $totalPoCount }})
                </button>
                <button type="button" data-po-filter="pending" role="tab" aria-selected="false"
                        class="po-status-tab px-3.5 py-1.5 rounded-lg text-xs font-bold text-[#475569] hover:text-[#1E2433] transition sk-num">
                    Pending ({{ $pendingPoCount }})
                </button>
                <button type="button" data-po-filter="received" role="tab" aria-selected="false"
                        class="po-status-tab px-3.5 py-1.5 rounded-lg text-xs font-bold text-[#475569] hover:text-[#1E2433] transition sk-num">
                    Diterima ({{ $receivedPoCount }})
                </button>
            </div>
        </div>

        <div id="poCardsContainer" class="space-y-4">
            @forelse($purchaseOrders as $po)
                @php
                    $filterGroup = in_array($po->status, ['pending', 'approved'], true) ? 'pending' : ($po->status === 'received' ? 'received' : 'other');
                    $poCopyLines = [
                        "Purchase Order: {$po->po_number}",
                        "Kepada: ".($po->distributor?->name ?? '-'),
                        'Daftar Pesanan:',
                    ];
                    foreach ($po->items as $copyItem) {
                        $barcodeText = $copyItem->product?->barcode ? "[{$copyItem->product->barcode}] " : '';
                        $unitText = $copyItem->product?->unit ?? 'pcs';
                        $poCopyLines[] = "- {$barcodeText}".($copyItem->product?->name ?? 'Produk')." x {$copyItem->qty_ordered} {$unitText}";
                    }
                    $poCopyLines[] = 'Estimasi Total: Rp '.number_format($po->total_amount, 0, ',', '.');
                    if ($po->notes) {
                        $poCopyLines[] = "Catatan: {$po->notes}";
                    }
                    $poCopyText = implode("\n", $poCopyLines);
                @endphp

                <article class="po-card sk-card overflow-hidden" data-po-status="{{ $filterGroup }}">
                    <!-- Header Kartu PO Terstruktur -->
                    <div class="px-5 py-4 bg-[#F8FAFC] border-b border-[#E2E8F0] flex flex-wrap items-start justify-between gap-3">
                        <div class="space-y-1 min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-mono font-extrabold text-sm sm:text-base text-[#1E2433]">{{ $po->po_number }}</span>
                                <span class="px-2.5 py-0.5 text-[11px]
                                    @if($po->status === 'pending') sk-badge-amber
                                    @elseif($po->status === 'approved') sk-badge-dark
                                    @elseif($po->status === 'received') rounded-full bg-emerald-100 border border-emerald-300 text-emerald-900 font-bold
                                    @else rounded-full bg-rose-100 border border-rose-300 text-rose-900 font-bold @endif">
                                    {{ strtoupper($po->status) }}
                                </span>
                            </div>
                            <div class="text-xs text-[#475569] flex flex-wrap items-center gap-x-2 gap-y-0.5">
                                <span class="font-bold text-[#1E2433]">{{ $po->distributor?->name ?? '-' }}</span>
                                @if($po->distributor?->email)
                                    <span class="font-mono">{{ $po->distributor->email }}</span>
                                @else
                                    <span class="text-rose-700 font-semibold">(Email belum diisi)</span>
                                @endif
                                <span>·</span>
                                <span class="sk-num">{{ $po->created_at?->format('d M Y, H:i') }}</span>
                            </div>
                        </div>

                        <div class="text-left sm:text-right shrink-0">
                            <div class="text-[11px] font-bold uppercase tracking-wider text-[#475569]">Total PO</div>
                            <div class="text-lg font-extrabold text-[#1E2433] sk-num">Rp {{ number_format($po->total_amount, 0, ',', '.') }}</div>
                        </div>
                    </div>

                    <!-- Body Kartu PO: Catatan & Rincian Item -->
                    <div class="p-5 space-y-4">
                        @if($po->notes || $po->review_note)
                            <div class="flex flex-wrap gap-2 text-xs">
                                @if($po->notes)
                                    <div class="rounded-lg bg-[#FEF3C7]/60 border border-[#FCD34D] px-3 py-1.5 text-[#1E2433]">
                                        <span class="font-bold">Catatan PO:</span> {{ $po->notes }}
                                    </div>
                                @endif
                                @if($po->review_note)
                                    <div class="rounded-lg bg-[#F1F5F9] border border-[#CBD5E1] px-3 py-1.5 text-[#475569]">
                                        <span class="font-bold text-[#1E2433]">Catatan Distributor:</span> {{ $po->review_note }}
                                    </div>
                                @endif
                            </div>
                        @endif

                        <form id="receive-po-{{ $po->id }}" method="POST" action="{{ route('receiving.po.receive', $po) }}">
                            @csrf
                            <div class="border border-[#E2E8F0] rounded-xl overflow-hidden">
                                <div class="sk-table-wrap">
                                    <table class="sk-table">
                                        <thead class="sk-thead">
                                        <tr>
                                            <th class="py-2.5 px-4">Produk &amp; Barcode</th>
                                            <th class="py-2.5 px-4 text-right">Qty Pesan</th>
                                            <th class="py-2.5 px-4 text-right">Qty Terima</th>
                                        </tr>
                                        </thead>
                                        <tbody class="sk-tbody text-xs">
                                        @foreach($po->items as $item)
                                            <tr>
                                                <td class="py-2.5 px-4">
                                                    <div class="flex flex-wrap items-center gap-1.5">
                                                        @if($item->product?->barcode)
                                                            <span class="font-mono font-bold px-1.5 py-0.5 rounded bg-[#FEF3C7] border border-[#FCD34D] text-[10px] text-[#1E2433]">{{ $item->product->barcode }}</span>
                                                        @endif
                                                        <span class="font-bold text-[#1E2433]">{{ $item->product?->name ?? 'Produk' }}</span>
                                                    </div>
                                                </td>
                                                <td class="py-2.5 px-4 text-right sk-num font-semibold text-[#475569]">
                                                    {{ $item->qty_ordered }} {{ $item->product?->unit ?? 'pcs' }}
                                                </td>
                                                <td class="py-2.5 px-4 text-right sk-num">
                                                    @if(in_array($po->status, ['pending', 'approved']))
                                                        <input type="number" name="received_qty[{{ $item->id }}]" value="{{ $item->qty_ordered }}" min="0"
                                                               class="sk-input !w-20 px-2.5 py-1 text-right text-xs font-extrabold">
                                                    @else
                                                        <span class="font-extrabold text-[#1E2433]">{{ $item->qty_received }} {{ $item->product?->unit ?? 'pcs' }}</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </form>

                        <!-- Footer Aksi Terkelompok Rapi -->
                        <div class="pt-3 border-t border-[#E2E8F0] flex flex-wrap items-end justify-between gap-4">
                            <!-- Grup Kiri: Tahap 1 - Kirim / Salin Pesanan ke Distributor -->
                            <div class="space-y-1.5">
                                <div class="text-[10px] font-extrabold uppercase tracking-wider text-[#475569]">
                                    1. Kirim Pesanan ke Distributor
                                </div>
                                <div class="flex flex-wrap items-center gap-2">
                                    @if($po->distributor?->email)
                                        <form method="POST" action="{{ route('receiving.po.send-email', $po) }}" class="inline">
                                            @csrf
                                            <button type="submit"
                                                    title="Kirim rincian PO ini ke {{ $po->distributor->email }}"
                                                    class="sk-btn-secondary px-3.5 py-2 text-xs">
                                                Kirim Email PO
                                            </button>
                                        </form>
                                    @else
                                        <button type="button" disabled
                                                title="Lengkapi alamat email distributor di menu Distributor terlebih dahulu"
                                                class="sk-btn-ghost px-3.5 py-2 text-xs opacity-50 cursor-not-allowed">
                                            Kirim Email PO
                                        </button>
                                    @endif

                                    <button type="button"
                                            class="copy-po-btn sk-btn-ghost hover:!border-[#F59E0B] px-3.5 py-2 text-xs"
                                            data-copy-text="{{ $poCopyText }}">
                                        Salin Pesanan
                                    </button>
                                </div>
                            </div>

                            <!-- Grup Kanan: Tahap 2 - Konfirmasi Barang Fisik Diterima -->
                            <div class="space-y-1.5 sm:text-right">
                                @if(in_array($po->status, ['pending', 'approved']))
                                    <div class="text-[10px] font-extrabold uppercase tracking-wider text-[#475569]">
                                        2. Setelah Barang Fisik Diterima
                                    </div>
                                    <button type="submit"
                                            form="receive-po-{{ $po->id }}"
                                            onclick="return confirm('Pastikan barang fisik untuk {{ $po->po_number }} sudah diterima sesuai Qty Terima. Lanjutkan tambah stok?');"
                                            class="sk-btn-primary px-4 py-2 text-xs">
                                        Konfirmasi Terima Barang &amp; Tambah Stok
                                    </button>
                                @elseif($po->status === 'received')
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-50 border border-emerald-200 text-xs font-semibold text-emerald-900 sk-num">
                                        Diterima {{ $po->received_at?->format('d/m/Y H:i') }}
                                        @if($po->receiver)
                                            · oleh {{ $po->receiver->name }}
                                        @endif
                                    </span>
                                @endif
                            </div>
                        </div>
                    </div>
                </article>
            @empty
                <div class="sk-card p-8 text-center text-sm text-[#475569]">
                    Belum ada Purchase Order yang tercatat.
                </div>
            @endforelse

            <div id="poFilterEmptyMessage" class="hidden sk-card p-8 text-center text-sm text-[#475569]">
                Tidak ada Purchase Order dengan status tersebut.
            </div>
        </div>
    </section>
</div>
@endsection

@push('scripts')
<script>
(function () {
    @php
        $receivingDistProducts = $distributors->mapWithKeys(function ($dist) {
            return [
                $dist->id => $dist->products->map(fn ($p) => [
                    'id' => $p->id,
                    'barcode' => $p->barcode,
                    'name' => $p->name,
                    'category' => $p->category?->name ?? '-',
                    'buy_price' => $p->buy_price,
                    'stock' => $p->stock,
                    'min_stock' => $p->min_stock,
                    'unit' => $p->unit,
                ])->values(),
            ];
        });
    @endphp
    const receivingDistProducts = @json($receivingDistProducts);

    const distSelect = document.getElementById('poDistributorSelect');
    const draftProductSelect = document.getElementById('draftProductSelect');
    const draftQtyInput = document.getElementById('draftQtyInput');
    const addDraftItemBtn = document.getElementById('addDraftItemBtn');
    const draftBody = document.getElementById('poDraftBody');
    const draftEmptyRow = document.getElementById('poDraftEmptyRow');
    const draftItemsCountBadge = document.getElementById('draftItemsCountBadge');
    const draftSubtotalDisplay = document.getElementById('draftSubtotalDisplay');
    const draftGrandTotalHeader = document.getElementById('draftGrandTotalHeader');
    const draftErrorBox = document.getElementById('poDraftError');
    const poForm = document.getElementById('poForm');

    const draftItems = [];

    const fmtRp = (n) => 'Rp ' + Math.max(0, Number(n || 0)).toLocaleString('id-ID');

    function escapeHtmlPo(str) {
        return String(str ?? '').replace(/[&<>"']/g, (ch) => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#39;',
        }[ch]));
    }

    function renderDraftTable() {
        if (!draftBody) return;

        draftBody.querySelectorAll('.po-draft-item-row').forEach((tr) => tr.remove());

        let totalAmount = 0;
        draftItems.forEach((item, index) => {
            const subtotal = item.buy_price * item.qty;
            totalAmount += subtotal;

            const tr = document.createElement('tr');
            tr.className = 'po-draft-item-row';
            tr.innerHTML = `
                <td class="py-2.5 px-4">
                    <div class="flex flex-wrap items-center gap-1.5">
                        <span class="font-mono font-bold px-1.5 py-0.5 rounded bg-[#FEF3C7] border border-[#FCD34D] text-[10px] text-[#1E2433]">${escapeHtmlPo(item.barcode)}</span>
                        <span class="font-bold text-[#1E2433]">${escapeHtmlPo(item.name)}</span>
                    </div>
                    <input type="hidden" name="items[${index}][product_id]" value="${item.product_id}">
                </td>
                <td class="py-2.5 px-4 text-right text-[#475569] sk-num">${fmtRp(item.buy_price)}</td>
                <td class="py-2.5 px-4 text-center sk-num">
                    <input type="number"
                           name="items[${index}][qty_ordered]"
                           value="${item.qty}"
                           min="1"
                           required
                           data-draft-idx="${index}"
                           class="draft-row-qty-input sk-input !w-20 px-2 py-1 text-center text-xs font-extrabold">
                </td>
                <td class="py-2.5 px-4 text-right font-extrabold text-[#1E2433] sk-num">${fmtRp(subtotal)}</td>
                <td class="py-2.5 px-4 text-right">
                    <button type="button" data-remove-idx="${index}"
                            class="draft-remove-btn px-2.5 py-1 rounded-lg bg-rose-50 border border-rose-300 hover:bg-rose-600 text-rose-800 hover:text-white text-[11px] font-bold transition">
                        Hapus
                    </button>
                </td>
            `;
            draftBody.appendChild(tr);
        });

        draftEmptyRow?.classList.toggle('hidden', draftItems.length > 0);
        if (draftItemsCountBadge) draftItemsCountBadge.textContent = `${draftItems.length} item`;
        if (draftSubtotalDisplay) draftSubtotalDisplay.textContent = fmtRp(totalAmount);
        if (draftGrandTotalHeader) draftGrandTotalHeader.textContent = fmtRp(totalAmount);
        if (draftItems.length > 0) draftErrorBox?.classList.add('hidden');
    }

    function addSelectedProductToDraft() {
        if (!draftProductSelect) return;
        const selectedOpt = draftProductSelect.options[draftProductSelect.selectedIndex];
        if (!selectedOpt || !selectedOpt.value || selectedOpt.disabled || selectedOpt.hidden) return;

        const productId = String(selectedOpt.value);
        const qty = Math.max(1, parseInt(draftQtyInput?.value || '1', 10) || 1);

        const existing = draftItems.find((i) => String(i.product_id) === productId);
        if (existing) {
            existing.qty += qty;
        } else {
            draftItems.push({
                product_id: productId,
                barcode: selectedOpt.dataset.barcode || '-',
                name: selectedOpt.dataset.name || selectedOpt.textContent,
                buy_price: parseInt(selectedOpt.dataset.buyPrice || '0', 10) || 0,
                unit: selectedOpt.dataset.unit || 'pcs',
                qty: qty,
            });
        }

        renderDraftTable();
    }

    addDraftItemBtn?.addEventListener('click', addSelectedProductToDraft);

    draftQtyInput?.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            addSelectedProductToDraft();
        }
    });

    draftBody?.addEventListener('input', function (e) {
        const qtyInput = e.target.closest('.draft-row-qty-input');
        if (!qtyInput) return;
        const idx = parseInt(qtyInput.dataset.draftIdx || '-1', 10);
        if (idx >= 0 && draftItems[idx]) {
            draftItems[idx].qty = Math.max(1, parseInt(qtyInput.value || '1', 10) || 1);
            const totalAmount = draftItems.reduce((sum, i) => sum + (i.buy_price * i.qty), 0);
            const subtotalCell = qtyInput.closest('tr')?.querySelector('td:nth-child(4)');
            if (subtotalCell) subtotalCell.textContent = fmtRp(draftItems[idx].buy_price * draftItems[idx].qty);
            if (draftSubtotalDisplay) draftSubtotalDisplay.textContent = fmtRp(totalAmount);
            if (draftGrandTotalHeader) draftGrandTotalHeader.textContent = fmtRp(totalAmount);
        }
    });

    draftBody?.addEventListener('click', function (e) {
        const removeBtn = e.target.closest('.draft-remove-btn');
        if (!removeBtn) return;
        const idx = parseInt(removeBtn.dataset.removeIdx || '-1', 10);
        if (idx >= 0) {
            draftItems.splice(idx, 1);
            renderDraftTable();
        }
    });

    poForm?.addEventListener('submit', function (e) {
        if (draftItems.length === 0) {
            addSelectedProductToDraft();
        }
        if (draftItems.length === 0) {
            e.preventDefault();
            draftErrorBox?.classList.remove('hidden');
        }
    });

    function syncPoProductsByDistributor() {
        if (!distSelect || !draftProductSelect) return;
        const distId = distSelect.value;
        const distProducts = receivingDistProducts[distId] || [];
        const hasLinked = distProducts.length > 0;
        let firstMatchingValue = '';
        let currentVisible = false;

        Array.from(draftProductSelect.options).forEach((opt) => {
            const matches = !hasLinked || opt.dataset.distributorId === distId;
            opt.hidden = !matches;
            opt.disabled = !matches;
            if (matches && !firstMatchingValue) {
                firstMatchingValue = opt.value;
            }
            if (matches && opt.value === draftProductSelect.value) {
                currentVisible = true;
            }
        });

        if (!currentVisible) {
            draftProductSelect.value = firstMatchingValue || '';
        }
    }

    distSelect?.addEventListener('change', syncPoProductsByDistributor);
    syncPoProductsByDistributor();

    // Filter status PO
    const filterTabs = document.querySelectorAll('.po-status-tab');
    const poCards = document.querySelectorAll('.po-card');
    const poFilterEmpty = document.getElementById('poFilterEmptyMessage');

    filterTabs.forEach((tab) => {
        tab.addEventListener('click', function () {
            const filter = this.dataset.poFilter || 'all';

            filterTabs.forEach((t) => {
                const active = t === this;
                t.setAttribute('aria-selected', active ? 'true' : 'false');
                t.classList.toggle('bg-[#1E2433]', active);
                t.classList.toggle('text-[#FEF3C7]', active);
                t.classList.toggle('font-extrabold', active);
                t.classList.toggle('shadow-sm', active);
                t.classList.toggle('text-[#475569]', !active);
                t.classList.toggle('font-bold', !active);
            });

            let visibleCount = 0;
            poCards.forEach((card) => {
                const match = filter === 'all' || card.dataset.poStatus === filter;
                card.classList.toggle('hidden', !match);
                if (match) visibleCount++;
            });

            poFilterEmpty?.classList.toggle('hidden', visibleCount > 0 || poCards.length === 0);
        });
    });

    // Salin rincian PO ke clipboard
    document.querySelectorAll('.copy-po-btn').forEach((btn) => {
        btn.addEventListener('click', function () {
            const text = this.dataset.copyText || '';
            const originalLabel = this.textContent;
            const onCopied = () => {
                this.textContent = 'Tersalin!';
                setTimeout(() => { this.textContent = originalLabel; }, 1500);
            };
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(text).then(onCopied).catch(() => {});
            }
        });
    });
})();
</script>
@endpush