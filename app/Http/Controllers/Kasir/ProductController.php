<?php

namespace App\Http\Controllers\Kasir;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Distributor;
use App\Models\Product;
use App\Models\StockLedger;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $categoryId = $request->query('category_id');
        $selectedDistributorId = $request->query('distributor_id');

        $products = Product::with(['category', 'distributor', 'priceChangeRequests' => function ($q) {
            $q->where('status', 'pending')->latest();
        }])
            ->withExists('transactionItems')
            ->withExists('purchaseOrderItems')
            ->withExists(['stockLedgers as non_initial_stock_ledgers_exists' => fn ($q) => $q->where('type', '!=', 'initial')])
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('barcode', 'like', "%{$search}%");
                });
            })
            ->when($categoryId, fn ($q) => $q->where('category_id', $categoryId))
            ->when($selectedDistributorId, fn ($q) => $q->where('distributor_id', $selectedDistributorId))
            ->orderBy('name')
            ->get();

        $products->each(function ($product) {
            $lockReason = method_exists($product, 'deletionLockReason')
                ? $product->deletionLockReason()
                : null;

            $product->can_delete = is_null($lockReason);
            $product->deletion_lock_reason = $lockReason;
        });

        $categories = Category::withCount('products')->orderBy('name')->get();
        $distributors = Distributor::where('is_active', true)->orderBy('name')->get();
        $nextBarcodesByCategory = [];
        foreach ($categories as $cat) {
            $nextBarcodesByCategory[$cat->id] = $this->nextBarcodeForCategory($cat);
        }
        $defaultNextBarcode = $this->nextBarcodeForPrefix('PRD');

        return view('kasir.products.index', compact(
            'products',
            'categories',
            'distributors',
            'search',
            'categoryId',
            'selectedDistributorId',
            'nextBarcodesByCategory',
            'defaultNextBarcode'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'barcode' => ['nullable', 'string', 'max:64', 'unique:products,barcode'],
            'name' => ['required', 'string', 'max:255'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'distributor_id' => ['nullable', 'exists:distributors,id'],
            'buy_price' => ['required', 'integer', 'min:0'],
            'sell_price' => ['required', 'integer', 'min:0'],
            'stock' => ['nullable', 'integer', 'min:0'],
            'min_stock' => ['required', 'integer', 'min:0'],
            'unit' => ['required', 'string', 'max:32'],
        ]);

        $barcode = trim((string) ($validated['barcode'] ?? ''));
        if ($barcode === '') {
            $category = ! empty($validated['category_id'])
                ? Category::find($validated['category_id'])
                : null;
            $barcode = $category
                ? $this->nextBarcodeForCategory($category)
                : $this->nextBarcodeForPrefix('PRD');
        }

        $product = DB::transaction(function () use ($validated, $barcode) {
            $initialStock = (int) ($validated['stock'] ?? 0);
            $product = Product::create([
                'barcode' => $barcode,
                'name' => trim($validated['name']),
                'category_id' => $validated['category_id'] ?? null,
                'distributor_id' => $validated['distributor_id'] ?? null,
                'buy_price' => (int) $validated['buy_price'],
                'sell_price' => (int) $validated['sell_price'],
                'stock' => $initialStock,
                'min_stock' => (int) $validated['min_stock'],
                'unit' => trim($validated['unit']),
                'is_active' => true,
            ]);

            if ($initialStock > 0) {
                StockLedger::create([
                    'product_id' => $product->id,
                    'user_id' => Auth::id(),
                    'type' => 'initial',
                    'qty_change' => $initialStock,
                    'stock_before' => 0,
                    'stock_after' => $initialStock,
                    'reference_type' => Product::class,
                    'reference_id' => $product->id,
                    'note' => 'Penambahan stok saat tambah produk baru',
                ]);
            }

            AuditService::log(
                'product.created',
                "Produk baru ditambahkan: {$product->name} ({$product->barcode})",
                $product,
                null,
                $product->only(['barcode', 'name', 'category_id', 'distributor_id', 'buy_price', 'sell_price', 'stock', 'min_stock', 'unit', 'is_active'])
            );

            return $product;
        });

        return back()->with('success', "Produk {$product->name} berhasil ditambahkan.");
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate([
            'barcode' => ['required', 'string', 'max:64', Rule::unique('products', 'barcode')->ignore($product->id)],
            'name' => ['required', 'string', 'max:255'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'distributor_id' => ['nullable', 'exists:distributors,id'],
            'buy_price' => ['required', 'integer', 'min:0'],
            'sell_price' => ['required', 'integer', 'min:0'],
            'min_stock' => ['required', 'integer', 'min:0'],
            'unit' => ['required', 'string', 'max:32'],
        ]);

        $newFields = [
            'barcode' => trim($validated['barcode']),
            'name' => trim($validated['name']),
            'category_id' => $validated['category_id'] ?? null,
            'distributor_id' => $validated['distributor_id'] ?? null,
            'buy_price' => (int) $validated['buy_price'],
            'sell_price' => (int) $validated['sell_price'],
            'min_stock' => (int) $validated['min_stock'],
            'unit' => trim($validated['unit']),
        ];

        $oldValues = $product->only(array_keys($newFields));
        $changed = [];
        foreach ($newFields as $key => $val) {
            if ((string) ($oldValues[$key] ?? '') !== (string) ($val ?? '')) {
                $changed[$key] = $val;
            }
        }

        if (empty($changed)) {
            return back()->with('success', 'Tidak ada perubahan yang disimpan.');
        }

        DB::transaction(function () use ($product, $oldValues, $changed) {
            $oldTracked = array_intersect_key($oldValues, $changed);
            $product->update($changed);

            AuditService::log(
                'product.updated',
                "Data produk {$product->name} diperbarui",
                $product,
                $oldTracked,
                $changed
            );
        });

        return back()->with('success', "Produk {$product->name} berhasil diperbarui dan langsung berlaku.");
    }

    public function toggleActive(Product $product): RedirectResponse
    {
        $oldStatus = $product->is_active;
        $newStatus = ! $oldStatus;

        $product->update(['is_active' => $newStatus]);

        AuditService::log(
            $newStatus ? 'product.activated' : 'product.deactivated',
            ($newStatus ? 'Mengaktifkan' : 'Menonaktifkan')." produk {$product->name}",
            $product,
            ['is_active' => $oldStatus],
            ['is_active' => $newStatus]
        );

        return back()->with('success', "Produk {$product->name} berhasil ".($newStatus ? 'diaktifkan' : 'dinonaktifkan').'.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        if ($lockReason = $product->deletionLockReason()) {
            return back()->with('error', "Produk {$product->name} tidak dapat dihapus ({$lockReason}). Gunakan tombol Nonaktifkan agar data transaksi, stok, dan audit log tetap aman.");
        }

        DB::transaction(function () use ($product) {
            $snapshot = $product->only(['barcode', 'name', 'buy_price', 'sell_price', 'stock']);
            $productId = $product->id;
            $productName = $product->name;

            $product->stockLedgers()->delete();
            $product->priceChangeRequests()->delete();
            $product->stockAdjustmentRequests()->delete();
            $product->delete();

            AuditService::log(
                'product.deleted',
                "Produk {$productName} dihapus",
                null,
                $snapshot,
                ['deleted_product_id' => $productId]
            );
        });

        return back()->with('success', 'Produk berhasil dihapus.');
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:categories,name'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        $category = Category::create($validated);

        AuditService::log('category.created', "Kategori baru: {$category->name}", $category, null, $validated);

        return back()->with('success', "Kategori {$category->name} berhasil ditambahkan.");
    }

    public function updateCategory(Request $request, Category $category): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('categories', 'name')->ignore($category->id)],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        $old = $category->only(['name', 'description']);
        $category->update($validated);

        AuditService::log('category.updated', "Kategori diperbarui: {$category->name}", $category, $old, $validated);

        return back()->with('success', "Kategori {$category->name} berhasil diperbarui.");
    }

    public function destroyCategory(Category $category): RedirectResponse
    {
        if ($category->products()->exists()) {
            return back()->with('error', "Kategori {$category->name} masih digunakan oleh produk.");
        }

        $name = $category->name;
        $category->delete();

        AuditService::log('category.deleted', "Kategori dihapus: {$name}");

        return back()->with('success', "Kategori {$name} berhasil dihapus.");
    }

    private function nextBarcodeForCategory(Category $category): string
    {
        return $this->nextBarcodeForPrefix($this->resolveCategoryPrefix($category));
    }

    private function resolveCategoryPrefix(Category $category): string
    {
        $existingBarcodes = Product::where('category_id', $category->id)->pluck('barcode');
        foreach ($existingBarcodes as $code) {
            if (preg_match('/^([A-Za-z]{2,5})-(\d+)$/', trim((string) $code), $m)) {
                return strtoupper($m[1]);
            }
        }

        $lower = Str::lower(trim($category->name));
        $knownPrefixes = [
            'makanan' => 'MK',
            'minuman' => 'MN',
            'sembako' => 'SB',
            'kopi' => 'KP',
            'teh' => 'TH',
            'snack' => 'SN',
            'bumbu' => 'BM',
        ];

        foreach ($knownPrefixes as $keyword => $prefix) {
            if (str_contains($lower, $keyword)) {
                return $prefix;
            }
        }

        $letters = preg_replace('/[^A-Z]/', '', strtoupper($category->name)) ?? '';
        if (strlen($letters) <= 1) {
            return $letters !== '' ? str_pad($letters, 2, 'X') : 'PR';
        }

        $first = $letters[0];
        $rest = substr($letters, 1);
        if (preg_match('/[BCDFGHJKLMNPQRSTVWXYZ]/', $rest, $m)) {
            return $first.$m[0];
        }

        return substr($letters, 0, 2);
    }

    private function nextBarcodeForPrefix(string $prefix): string
    {
        $prefixUpper = strtoupper($prefix);
        $pattern = '/^'.preg_quote($prefixUpper, '/').'-(\d+)$/i';

        $maxSeq = 0;
        $existing = Product::where('barcode', 'like', $prefixUpper.'-%')->pluck('barcode');
        foreach ($existing as $barcode) {
            if (preg_match($pattern, trim((string) $barcode), $matches)) {
                $maxSeq = max($maxSeq, (int) $matches[1]);
            }
        }

        $nextSeq = $maxSeq + 1;
        do {
            $candidate = $prefixUpper.'-'.str_pad((string) $nextSeq, 3, '0', STR_PAD_LEFT);
            $exists = Product::where('barcode', $candidate)->exists();
            if ($exists) {
                $nextSeq++;
            }
        } while ($exists);

        return $candidate;
    }
}