<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Distributor extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'phone', 'email', 'address', 'is_active'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function purchaseOrders(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class);
    }

    public function deletionLockReason(): ?string
    {
        $hasProducts = array_key_exists('products_count', $this->attributes)
            ? ((int) $this->attributes['products_count'] > 0)
            : $this->products()->exists();

        $hasPos = array_key_exists('purchase_orders_count', $this->attributes)
            ? ((int) $this->attributes['purchase_orders_count'] > 0)
            : $this->purchaseOrders()->exists();

        if ($hasProducts && $hasPos) {
            return 'Sudah memiliki relasi produk dan riwayat PO';
        }

        if ($hasProducts) {
            return 'Sudah memiliki relasi produk';
        }

        if ($hasPos) {
            return 'Sudah memiliki riwayat PO';
        }

        return null;
    }

    public function canBeDeleted(): bool
    {
        return $this->deletionLockReason() === null;
    }
}
