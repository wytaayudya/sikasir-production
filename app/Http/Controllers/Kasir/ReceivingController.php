<?php

namespace App\Http\Controllers\Kasir;

use App\Http\Controllers\Controller;
use App\Mail\DistributorRestockMail;
use App\Models\Distributor;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Services\AuditService;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ReceivingController extends Controller
{
    public function index(Request $request): View
    {
        $selectedDistributorId = $request->query('distributor_id');

        $purchaseOrders = PurchaseOrder::with(['distributor', 'creator', 'reviewer', 'receiver', 'items.product'])
            ->latest()
            ->get();

        $distributors = Distributor::with(['products' => fn ($q) => $q->with('category')->where('is_active', true)->orderBy('name')])
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
        $products = Product::with('category')->where('is_active', true)->orderBy('name')->get();

        return view('kasir.receiving.index', compact('purchaseOrders', 'distributors', 'products', 'selectedDistributorId'));
    }

    public function storePo(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'distributor_id' => ['required', 'exists:distributors,id'],
            'notes' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.qty_ordered' => ['required', 'integer', 'min:1'],
        ]);

        $po = DB::transaction(function () use ($validated) {
            $totalAmount = 0;
            $lines = [];

            foreach ($validated['items'] as $item) {
                $product = Product::findOrFail($item['product_id']);
                $qty = (int) $item['qty_ordered'];
                $subtotal = $product->buy_price * $qty;
                $totalAmount += $subtotal;

                $lines[] = [
                    'product_id' => $product->id,
                    'qty_ordered' => $qty,
                    'buy_price' => $product->buy_price,
                    'subtotal' => $subtotal,
                ];
            }

            $po = PurchaseOrder::create([
                'po_number' => 'PO-'.now()->format('YmdHis').'-'.strtoupper(Str::random(4)),
                'distributor_id' => $validated['distributor_id'],
                'created_by' => Auth::id(),
                'status' => 'pending',
                'total_amount' => $totalAmount,
                'notes' => $validated['notes'] ?? null,
            ]);

            foreach ($lines as $line) {
                PurchaseOrderItem::create($line + ['purchase_order_id' => $po->id]);
            }

            AuditService::log(
                'po.created',
                "PO {$po->po_number} diajukan ke distributor {$po->distributor->name}",
                $po,
                null,
                ['po_number' => $po->po_number, 'total_amount' => $totalAmount]
            );

            return $po;
        });

        return back()->with('success', "Purchase Order {$po->po_number} berhasil dibuat dengan status PENDING. Silakan kirim email PO atau salin rincian pesanan ke distributor di bawah.");
    }

    public function sendPoEmail(PurchaseOrder $purchaseOrder): RedirectResponse
    {
        $purchaseOrder->load(['distributor', 'items.product']);

        $distributor = $purchaseOrder->distributor;
        $recipientEmail = trim((string) ($distributor?->email ?? ''));
        if (! $distributor || $recipientEmail === '') {
            return back()->with('error', 'Distributor pada PO ini belum memiliki alamat email. Lengkapi email di menu Distributor terlebih dahulu.');
        }

        $items = $purchaseOrder->items->map(function (PurchaseOrderItem $item) {
            $product = $item->product;

            return [
                'name' => $product?->name ?? 'Produk',
                'barcode' => $product?->barcode ?? '-',
                'stock' => (int) ($product?->stock ?? 0),
                'min_stock' => (int) ($product?->min_stock ?? 0),
                'qty' => (int) $item->qty_ordered,
                'unit' => $product?->unit ?? 'pcs',
            ];
        })->all();

        $subject = "Purchase Order {$purchaseOrder->po_number} - {$distributor->name} (UMKM TJSL)";
        $senderName = Auth::user()?->name ?? 'Admin Toko UMKM TJSL';

        Mail::to($recipientEmail)->send(new DistributorRestockMail(
            distributor: $distributor,
            emailSubject: $subject,
            items: $items,
            notes: $purchaseOrder->notes,
            requestedBy: $senderName,
            poNumber: $purchaseOrder->po_number,
            totalAmount: (int) $purchaseOrder->total_amount,
        ));

        AuditService::log(
            'po.email_sent',
            "Email PO {$purchaseOrder->po_number} dikirim ke distributor {$distributor->name} ({$recipientEmail})",
            $purchaseOrder,
            null,
            [
                'po_number' => $purchaseOrder->po_number,
                'distributor_id' => $distributor->id,
                'recipient_email' => $recipientEmail,
                'items_count' => count($items),
            ]
        );

        return back()->with('success', "Email PO {$purchaseOrder->po_number} berhasil dikirim ke {$distributor->name} ({$recipientEmail}).");
    }

    public function receive(Request $request, PurchaseOrder $purchaseOrder): RedirectResponse
    {
        if (! in_array($purchaseOrder->status, ['pending', 'approved'], true)) {
            return back()->with('error', 'PO ini sudah diterima atau ditolak.');
        }

        $validated = $request->validate([
            'received_qty' => ['nullable', 'array'],
            'received_qty.*' => ['integer', 'min:0'],
        ]);

        DB::transaction(function () use ($purchaseOrder, $validated) {
            $purchaseOrder->load('items.product');

            foreach ($purchaseOrder->items as $item) {
                $qtyReceived = isset($validated['received_qty'][$item->id])
                    ? (int) $validated['received_qty'][$item->id]
                    : $item->qty_ordered;

                $item->update(['qty_received' => $qtyReceived]);

                if ($qtyReceived > 0) {
                    $product = Product::lockForUpdate()->findOrFail($item->product_id);
                    StockService::recordMovement(
                        $product,
                        'purchase',
                        $product->stock + $qtyReceived,
                        $purchaseOrder,
                        "Penerimaan barang {$purchaseOrder->po_number}"
                    );
                }
            }

            $purchaseOrder->update([
                'status' => 'received',
                'received_by' => Auth::id(),
                'received_at' => now(),
            ]);

            AuditService::log(
                'po.received',
                "Barang untuk PO {$purchaseOrder->po_number} diterima oleh Kasir",
                $purchaseOrder,
                ['status' => 'approved'],
                ['status' => 'received']
            );
        });

        return back()->with('success', "Penerimaan barang PO {$purchaseOrder->po_number} berhasil dicatat dan stok bertambah.");
    }
}
