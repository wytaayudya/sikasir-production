<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id',
        'distributor_id',
        'barcode',
        'name',
        'buy_price',
        'sell_price',
        'stock',
        'min_stock',
        'unit',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'buy_price' => 'integer',
            'sell_price' => 'integer',
            'stock' => 'integer',
            'min_stock' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function distributor(): BelongsTo
    {
        return $this->belongsTo(Distributor::class);
    }

    public function transactionItems(): HasMany
    {
        return $this->hasMany(TransactionItem::class);
    }

    public function purchaseOrderItems(): HasMany
    {
        return $this->hasMany(PurchaseOrderItem::class);
    }

    public function stockLedgers(): HasMany
    {
        return $this->hasMany(StockLedger::class);
    }

    public function priceChangeRequests(): HasMany
    {
        return $this->hasMany(PriceChangeRequest::class);
    }

    public function stockAdjustmentRequests(): HasMany
    {
        return $this->hasMany(StockAdjustmentRequest::class);
    }

    public function hasTransactionHistory(): bool
    {
        return $this->transactionItems()->exists();
    }

    public function hasPurchaseOrderHistory(): bool
    {
        return $this->purchaseOrderItems()->exists();
    }

    public function hasStockMutationHistory(): bool
    {
        return $this->stockLedgers()->where('type', '!=', 'initial')->exists();
    }

    public function deletionLockReason(): ?string
    {
        $hasTrx = array_key_exists('transaction_items_exists', $this->attributes)
            ? (bool) $this->attributes['transaction_items_exists']
            : $this->hasTransactionHistory();

        if ($hasTrx) {
            return 'Sudah memiliki riwayat transaksi';
        }

        $hasPo = array_key_exists('purchase_order_items_exists', $this->attributes)
            ? (bool) $this->attributes['purchase_order_items_exists']
            : $this->hasPurchaseOrderHistory();

        if ($hasPo) {
            return 'Sudah memiliki riwayat penerimaan / PO';
        }

        $hasMutation = array_key_exists('non_initial_stock_ledgers_exists', $this->attributes)
            ? (bool) $this->attributes['non_initial_stock_ledgers_exists']
            : $this->hasStockMutationHistory();

        if ($hasMutation) {
            return 'Sudah memiliki riwayat mutasi stok';
        }

        return null;
    }

    public function canBeDeleted(): bool
    {
        return $this->deletionLockReason() === null;
    }

    public function isLowStock(): bool
    {
        return $this->stock <= $this->min_stock;
    }
}
