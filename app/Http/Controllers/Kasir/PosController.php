<?php

namespace App\Http\Controllers\Kasir;

use App\Http\Controllers\Controller;
use App\Models\CashierShift;
use App\Models\Category;
use App\Models\PaymentStatusLog;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\User;
use App\Services\AuditService;
use App\Services\QrisGateway;
use App\Services\QrisPaymentService;
use App\Services\StockService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PosController extends Controller
{
    public function index(Request $request): View
    {
        $sessionQrisId = (int) session('pos_qris_transaction_id', 0);
        if ($sessionQrisId > 0) {
            $sessionQris = Transaction::query()->find($sessionQrisId);
            if ($sessionQris?->payment_status === 'paid') {
                session()->forget(['pos_cart', 'pos_hold_id', 'pos_qris_transaction_id']);
            }
        }

        $search = trim((string) $request->query('q', ''));

        $products = Product::query()
            ->with('category')
            ->where('is_active', true)
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('barcode', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->get();

        $cart = $this->syncCartWithLatestProducts(session('pos_cart', []));
        session(['pos_cart' => $cart]);

        $heldTransactions = Transaction::with('items')
            ->where('cashier_id', Auth::id())
            ->where('status', 'hold')
            ->latest()
            ->get();

        $activeShift = $this->getOpenShift();

        $recentTransactions = Transaction::where('cashier_id', Auth::id())
            ->where('status', 'completed')
            ->where('payment_status', 'paid')
            ->latest('paid_at')
            ->limit(5)
            ->get();

        $categories = Category::orderBy('name')->get();

        return view('kasir.pos.index', compact(
            'products',
            'categories',
            'cart',
            'heldTransactions',
            'activeShift',
            'recentTransactions',
            'search'
        ));
    }

    public function addToCart(Request $request): RedirectResponse
    {
        if (! $this->getOpenShift()) {
            return $this->requireOpenShiftResponse();
        }

        $validated = $request->validate([
            'barcode' => ['nullable', 'string'],
            'product_id' => ['nullable', 'integer', 'exists:products,id'],
            'qty' => ['nullable', 'integer', 'min:1'],
        ]);

        $qty = $validated['qty'] ?? 1;

        $product = null;
        if (! empty($validated['product_id'])) {
            $product = Product::where('id', $validated['product_id'])->where('is_active', true)->first();
        } elseif (! empty($validated['barcode'])) {
            $product = Product::where('barcode', trim($validated['barcode']))->where('is_active', true)->first();
        }

        if (! $product) {
            return back()->with('error', 'Produk tidak ditemukan atau sedang nonaktif.');
        }

        $cart = session('pos_cart', []);
        $currentQty = $cart[$product->id]['qty'] ?? 0;
        $newQty = $currentQty + $qty;

        if ($newQty > $product->stock) {
            return back()->with('error', "Stok {$product->name} tidak mencukupi (tersedia: {$product->stock}).");
        }

        $cart[$product->id] = [
            'product_id' => $product->id,
            'barcode' => $product->barcode,
            'name' => $product->name,
            'sell_price' => $product->sell_price,
            'qty' => $newQty,
            'stock' => $product->stock,
        ];

        session(['pos_cart' => $cart]);

        return back()->with('success', "{$product->name} ditambahkan ke keranjang.");
    }

    public function updateCart(Request $request): RedirectResponse
    {
        if (! $this->getOpenShift()) {
            return $this->requireOpenShiftResponse();
        }

        $validated = $request->validate([
            'product_id' => ['required', 'integer'],
            'qty' => ['required', 'integer', 'min:0'],
        ]);

        $cart = session('pos_cart', []);
        $productId = (int) $validated['product_id'];

        if (! isset($cart[$productId])) {
            return back()->with('error', 'Item tidak ada di keranjang.');
        }

        if ($validated['qty'] === 0) {
            unset($cart[$productId]);
            session(['pos_cart' => $cart]);

            return back()->with('success', 'Item dihapus dari keranjang.');
        }

        $product = Product::find($productId);
        if (! $product || ! $product->is_active) {
            unset($cart[$productId]);
            session(['pos_cart' => $cart]);

            return back()->with('error', 'Produk sudah nonaktif dan dihapus dari keranjang.');
        }

        if ($validated['qty'] > $product->stock) {
            return back()->with('error', "Stok {$product->name} hanya tersisa {$product->stock}.");
        }

        $cart[$productId]['qty'] = (int) $validated['qty'];
        $cart[$productId]['sell_price'] = $product->sell_price;
        $cart[$productId]['stock'] = $product->stock;

        session(['pos_cart' => $cart]);

        return back();
    }

    public function removeFromCart(Request $request): RedirectResponse
    {
        if (! $this->getOpenShift()) {
            return $this->requireOpenShiftResponse();
        }

        $validated = $request->validate([
            'product_id' => ['required', 'integer'],
        ]);

        $cart = session('pos_cart', []);
        unset($cart[(int) $validated['product_id']]);
        session(['pos_cart' => $cart]);

        return back()->with('success', 'Item dihapus dari keranjang.');
    }

    public function clearCart(): RedirectResponse
    {
        if (! $this->getOpenShift()) {
            return $this->requireOpenShiftResponse();
        }

        session()->forget(['pos_cart', 'pos_hold_id']);

        return back()->with('success', 'Keranjang dikosongkan.');
    }

    public function checkout(
        Request $request,
        QrisGateway $gateway,
        QrisPaymentService $qrisPayments,
    ): RedirectResponse|JsonResponse {
        $openShift = $this->getOpenShift();
        if (! $openShift) {
            return $this->requireOpenShiftResponse();
        }

        $validated = $request->validate([
            'action' => ['required', 'in:pay,hold'],
            'payment_method' => ['required_if:action,pay', 'nullable', 'in:tunai,qris'],
            'paid_amount' => ['nullable', 'integer', 'min:0'],
            'discount' => ['nullable', 'integer', 'min:0'],
            'qris_reference' => ['nullable', 'string', 'max:100'],
            'customer_note' => ['nullable', 'string', 'max:255'],
            'items' => ['nullable', 'array'],
            'items.*.product_id' => ['required_with:items', 'integer', 'exists:products,id'],
            'items.*.qty' => ['required_with:items', 'integer', 'min:1'],
        ]);

        $rawItems = $validated['items'] ?? array_values(session('pos_cart', []));
        if (empty($rawItems)) {
            return back()->withErrors(['cart' => 'Keranjang belanja masih kosong.']);
        }

        $discount = (int) ($validated['discount'] ?? 0);

        if ($validated['action'] === 'pay' && $validated['payment_method'] === 'qris') {
            return $this->createQrisCheckout($validated, $rawItems, $discount, $openShift, $gateway, $qrisPayments);
        }

        try {
            $transaction = DB::transaction(function () use ($validated, $rawItems, $discount, $openShift) {
                $subtotal = 0;
                $preparedItems = [];

                foreach ($rawItems as $item) {
                    $product = Product::lockForUpdate()->findOrFail($item['product_id']);
                    $qty = (int) $item['qty'];

                    if (! $product->is_active) {
                        throw new \RuntimeException("Produk {$product->name} sedang nonaktif.");
                    }

                    if ($validated['action'] === 'pay' && $product->stock < $qty) {
                        throw new \RuntimeException("Stok {$product->name} tidak mencukupi (tersedia: {$product->stock}).");
                    }

                    $lineSubtotal = $product->sell_price * $qty;
                    $subtotal += $lineSubtotal;

                    $preparedItems[] = [
                        'product' => $product,
                        'qty' => $qty,
                        'sell_price' => $product->sell_price,
                        'buy_price' => $product->buy_price,
                        'subtotal' => $lineSubtotal,
                    ];
                }

                $totalAmount = max(0, $subtotal - $discount);
                $holdId = session('pos_hold_id');

                if ($validated['action'] === 'hold') {
                    $trx = $holdId
                        ? Transaction::where('id', $holdId)->where('status', 'hold')->first()
                        : null;

                    if (! $trx) {
                        $trx = new Transaction([
                            'invoice_number' => $this->generateInvoiceNumber('HLD'),
                            'cashier_id' => Auth::id(),
                        ]);
                    }

                    $trx->fill([
                        'status' => 'hold',
                        'payment_method' => null,
                        'payment_status' => null,
                        'subtotal' => $subtotal,
                        'discount' => $discount,
                        'total_amount' => $totalAmount,
                        'paid_amount' => 0,
                        'change_amount' => 0,
                        'customer_note' => $validated['customer_note'] ?? null,
                    ]);
                    $trx->save();
                    $trx->items()->delete();

                    foreach ($preparedItems as $line) {
                        TransactionItem::create([
                            'transaction_id' => $trx->id,
                            'product_id' => $line['product']->id,
                            'product_name' => $line['product']->name,
                            'barcode' => $line['product']->barcode,
                            'buy_price' => $line['buy_price'],
                            'sell_price' => $line['sell_price'],
                            'qty' => $line['qty'],
                            'subtotal' => $line['subtotal'],
                        ]);
                    }

                    return $trx;
                }

                $paymentMethod = $validated['payment_method'];
                $paidAmount = $paymentMethod === 'qris'
                    ? $totalAmount
                    : (int) ($validated['paid_amount'] ?? 0);

                if ($paymentMethod === 'tunai' && $paidAmount < $totalAmount) {
                    throw new \RuntimeException('Jumlah bayar tunai kurang dari total belanja.');
                }

                $changeAmount = max(0, $paidAmount - $totalAmount);

                $shift = CashierShift::lockForUpdate()->findOrFail($openShift->id);

                $trx = $holdId
                    ? Transaction::where('id', $holdId)->where('status', 'hold')->first()
                    : null;

                if ($trx) {
                    $trx->items()->delete();
                    $trx->invoice_number = $this->generateInvoiceNumber('INV');
                } else {
                    $trx = new Transaction([
                        'invoice_number' => $this->generateInvoiceNumber('INV'),
                        'cashier_id' => Auth::id(),
                    ]);
                }

                $trx->fill([
                    'shift_id' => $shift->id,
                    'status' => 'completed',
                    'payment_method' => $paymentMethod,
                    'payment_status' => 'paid',
                    'subtotal' => $subtotal,
                    'discount' => $discount,
                    'total_amount' => $totalAmount,
                    'paid_amount' => $paidAmount,
                    'change_amount' => $changeAmount,
                    'qris_reference' => $paymentMethod === 'qris'
                        ? (($validated['qris_reference'] ?? null) ?: 'QRIS-'.strtoupper(Str::random(8)))
                        : null,
                    'customer_note' => $validated['customer_note'] ?? null,
                    'paid_at' => now(),
                ]);
                $trx->save();

                foreach ($preparedItems as $line) {
                    $product = $line['product'];
                    TransactionItem::create([
                        'transaction_id' => $trx->id,
                        'product_id' => $product->id,
                        'product_name' => $product->name,
                        'barcode' => $product->barcode,
                        'buy_price' => $line['buy_price'],
                        'sell_price' => $line['sell_price'],
                        'qty' => $line['qty'],
                        'subtotal' => $line['subtotal'],
                    ]);

                    StockService::recordMovement(
                        $product,
                        'sale',
                        $product->stock - $line['qty'],
                        $trx,
                        "Penjualan POS {$trx->invoice_number}",
                    );
                }

                if ($paymentMethod === 'tunai') {
                    $shift->total_cash_sales += $totalAmount;
                    $shift->expected_cash = $shift->opening_cash + $shift->total_cash_sales;
                } else {
                    $shift->total_qris_sales += $totalAmount;
                }
                $shift->total_transactions += 1;
                $shift->save();

                AuditService::log(
                    'transaction.completed',
                    "Transaksi {$trx->invoice_number} ({$paymentMethod}) total Rp ".number_format($totalAmount, 0, ',', '.'),
                    $trx,
                    null,
                    ['total_amount' => $totalAmount, 'payment_method' => $paymentMethod]
                );
                PaymentStatusLog::create([
                    'transaction_id' => $trx->id,
                    'from_status' => null,
                    'to_status' => 'paid',
                    'source' => 'cashier',
                    'note' => 'Pembayaran tunai diselesaikan.',
                    'created_at' => now(),
                ]);

                return $trx;
            });
        } catch (\RuntimeException $e) {
            return back()->withErrors(['checkout' => $e->getMessage()]);
        }

        session()->forget(['pos_cart', 'pos_hold_id']);

        if ($transaction->status === 'hold') {
            return redirect()->route('pos.index')->with('success', "Transaksi {$transaction->invoice_number} berhasil di-hold.");
        }

        return redirect()->route('pos.receipt', $transaction)->with('success', "Pembayaran {$transaction->invoice_number} berhasil.");
    }

    private function createQrisCheckout(
        array $validated,
        array $rawItems,
        int $discount,
        CashierShift $openShift,
        QrisGateway $gateway,
        QrisPaymentService $qrisPayments,
    ): JsonResponse {
        try {
            [$transaction, $created] = DB::transaction(function () use ($validated, $rawItems, $discount, $openShift, $qrisPayments) {
                User::query()->lockForUpdate()->findOrFail(Auth::id());

                $active = Transaction::query()
                    ->where('cashier_id', Auth::id())
                    ->where('payment_method', 'qris')
                    ->where('payment_status', 'pending')
                    ->lockForUpdate()
                    ->latest('id')
                    ->first();

                if ($active) {
                    if ($active->qris_expires_at && $active->qris_expires_at->isPast()) {
                        $qrisPayments->transition($active, 'expired', 'system', 'Melewati waktu kedaluwarsa.');
                    } else {
                        if (! $this->sameCart($active, $rawItems, $discount)) {
                            throw new \RuntimeException('Masih ada QRIS aktif. Selesaikan atau batalkan QR tersebut terlebih dahulu.');
                        }

                        return [$active, false];
                    }
                }

                $subtotal = 0;
                $preparedItems = [];

                foreach ($rawItems as $item) {
                    $product = Product::query()->lockForUpdate()->findOrFail($item['product_id']);
                    $qty = (int) $item['qty'];

                    if (! $product->is_active) {
                        throw new \RuntimeException("Produk {$product->name} sedang nonaktif.");
                    }
                    if ($product->stock < $qty) {
                        throw new \RuntimeException("Stok {$product->name} tidak mencukupi (tersedia: {$product->stock}).");
                    }

                    $lineSubtotal = $product->sell_price * $qty;
                    $subtotal += $lineSubtotal;
                    $preparedItems[] = [
                        'product' => $product,
                        'qty' => $qty,
                        'sell_price' => $product->sell_price,
                        'buy_price' => $product->buy_price,
                        'subtotal' => $lineSubtotal,
                    ];
                }

                $totalAmount = max(0, $subtotal - $discount);
                $holdId = session('pos_hold_id');
                $transaction = $holdId
                    ? Transaction::query()->where('id', $holdId)->where('cashier_id', Auth::id())->where('status', 'hold')->lockForUpdate()->first()
                    : null;

                if ($transaction) {
                    $transaction->items()->delete();
                    $transaction->invoice_number = $this->generateInvoiceNumber('INV');
                } else {
                    $transaction = new Transaction([
                        'invoice_number' => $this->generateInvoiceNumber('INV'),
                        'cashier_id' => Auth::id(),
                    ]);
                }

                $expiresAt = now()->addMinutes((int) config('services.midtrans.qris_expiry_minutes', 15));
                $transaction->fill([
                    'shift_id' => $openShift->id,
                    'status' => 'completed',
                    'payment_method' => 'qris',
                    'payment_status' => 'pending',
                    'subtotal' => $subtotal,
                    'discount' => $discount,
                    'total_amount' => $totalAmount,
                    'paid_amount' => 0,
                    'change_amount' => 0,
                    'qris_reference' => null,
                    'gateway_ref' => $transaction->invoice_number,
                    'qris_payload' => null,
                    'qris_expires_at' => $expiresAt,
                    'customer_note' => $validated['customer_note'] ?? null,
                    'paid_at' => null,
                ]);
                $transaction->save();

                foreach ($preparedItems as $line) {
                    TransactionItem::create([
                        'transaction_id' => $transaction->id,
                        'product_id' => $line['product']->id,
                        'product_name' => $line['product']->name,
                        'barcode' => $line['product']->barcode,
                        'buy_price' => $line['buy_price'],
                        'sell_price' => $line['sell_price'],
                        'qty' => $line['qty'],
                        'subtotal' => $line['subtotal'],
                    ]);
                }

                PaymentStatusLog::create([
                    'transaction_id' => $transaction->id,
                    'from_status' => null,
                    'to_status' => 'pending',
                    'source' => 'cashier',
                    'note' => 'QRIS Sandbox dibuat; menunggu pembayaran.',
                    'created_at' => now(),
                ]);
                AuditService::log(
                    'payment.qris_created',
                    "QRIS untuk transaksi {$transaction->invoice_number} menunggu pembayaran.",
                    $transaction,
                    null,
                    ['payment_status' => 'pending', 'total_amount' => $totalAmount],
                );

                return [$transaction, true];
            });
        } catch (\RuntimeException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        session(['pos_qris_transaction_id' => $transaction->id]);

        if ($created) {
            try {
                $charge = $gateway->createCharge(
                    $transaction->invoice_number,
                    $transaction->total_amount,
                    (int) config('services.midtrans.qris_expiry_minutes', 15),
                );
            } catch (ConnectionException|RequestException|\RuntimeException $exception) {
                Log::error('Midtrans QRIS charge creation failed.', [
                    'transaction_id' => $transaction->id,
                    'error' => $exception->getMessage(),
                ]);
                $qrisPayments->transition($transaction, 'cancelled', 'system', 'Gagal membuat charge QRIS di Midtrans.');

                return response()->json(['message' => 'QRIS tidak dapat dibuat. Periksa konfigurasi dan koneksi gateway, lalu coba lagi.'], 502);
            }

            DB::transaction(function () use ($transaction, $charge) {
                $locked = Transaction::query()->lockForUpdate()->findOrFail($transaction->id);
                $locked->gateway_ref = $charge['gateway_ref'];
                $locked->qris_payload = $charge['payload'];
                $locked->qris_expires_at = $charge['expires_at'];
                $locked->save();
            });
            $transaction->refresh();
        } elseif (! $transaction->qris_payload) {
            return response()->json(['message' => 'QRIS sedang disiapkan. Tunggu sebentar lalu coba lagi.'], 409);
        }

        return response()->json([
            'transaction_id' => $transaction->id,
            'invoice_number' => $transaction->invoice_number,
            'total_amount' => $transaction->total_amount,
            'qris_url' => route('qris.image', $transaction),
            'expires_at' => $transaction->qris_expires_at?->toIso8601String(),
            'status_url' => route('qris.status', $transaction),
            'check_url' => route('qris.check', $transaction),
            'cancel_url' => route('qris.cancel', $transaction),
            'receipt_url' => route('pos.receipt', $transaction),
        ]);
    }

    private function sameCart(Transaction $transaction, array $rawItems, int $discount): bool
    {
        if ((int) $transaction->discount !== $discount) {
            return false;
        }

        $existing = $transaction->items->mapWithKeys(fn (TransactionItem $item) => [$item->product_id => $item->qty])->all();
        $requested = collect($rawItems)->mapWithKeys(fn (array $item) => [(int) $item['product_id'] => (int) $item['qty']])->all();
        ksort($existing);
        ksort($requested);

        return $existing === $requested;
    }

    public function resumeHold(Transaction $transaction): RedirectResponse
    {
        if (! $this->getOpenShift()) {
            return $this->requireOpenShiftResponse();
        }

        if ($transaction->cashier_id !== Auth::id() || $transaction->status !== 'hold') {
            abort(403);
        }

        $transaction->load('items.product');
        $cart = [];

        foreach ($transaction->items as $item) {
            if ($item->product && $item->product->is_active) {
                $cart[$item->product_id] = [
                    'product_id' => $item->product_id,
                    'barcode' => $item->product->barcode,
                    'name' => $item->product->name,
                    'sell_price' => $item->product->sell_price,
                    'qty' => $item->qty,
                    'stock' => $item->product->stock,
                ];
            }
        }

        session([
            'pos_cart' => $cart,
            'pos_hold_id' => $transaction->id,
        ]);

        return redirect()->route('pos.index')->with('success', "Transaksi hold {$transaction->invoice_number} dipanggil kembali ke keranjang.");
    }

    public function cancelHold(Transaction $transaction): RedirectResponse
    {
        if (! $this->getOpenShift()) {
            return $this->requireOpenShiftResponse();
        }

        if ($transaction->cashier_id !== Auth::id() || $transaction->status !== 'hold') {
            abort(403);
        }

        $transaction->update(['status' => 'cancelled']);

        if (session('pos_hold_id') === $transaction->id) {
            session()->forget(['pos_cart', 'pos_hold_id']);
        }

        return back()->with('success', "Transaksi hold {$transaction->invoice_number} dibatalkan.");
    }

    public function receipt(Transaction $transaction): View
    {
        if (! Auth::user()->isKasir() && $transaction->cashier_id !== Auth::id()) {
            abort(403);
        }

        $transaction->load('items', 'cashier');

        return view('kasir.pos.receipt', compact('transaction'));
    }

    private function syncCartWithLatestProducts(array $cart): array
    {
        if (empty($cart)) {
            return [];
        }

        $products = Product::whereIn('id', array_keys($cart))
            ->where('is_active', true)
            ->get()
            ->keyBy('id');

        $synced = [];
        foreach ($cart as $productId => $item) {
            $product = $products->get($productId);
            if (! $product) {
                continue;
            }
            $synced[$productId] = [
                'product_id' => $product->id,
                'barcode' => $product->barcode,
                'name' => $product->name,
                'sell_price' => $product->sell_price,
                'qty' => min((int) $item['qty'], max(1, $product->stock)),
                'stock' => $product->stock,
            ];
        }

        return $synced;
    }

    private function generateInvoiceNumber(string $prefix): string
    {
        return $prefix.'-'.now()->format('YmdHis').'-'.strtoupper(Str::random(4));
    }

    private function getOpenShift(): ?CashierShift
    {
        return CashierShift::where('cashier_id', Auth::id())
            ->where('status', 'open')
            ->latest('opened_at')
            ->first();
    }

    private function requireOpenShiftResponse(): RedirectResponse
    {
        return redirect()
            ->route('pos.index')
            ->with('error', 'Kasir belum dibuka. Silakan buka shift kasir terlebih dahulu sebelum melakukan transaksi POS.');
    }
}
