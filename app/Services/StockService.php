<?php

namespace App\Services;

use App\Models\Product;
use App\Models\StockLedger;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class StockService
{
    public static function recordMovement(
        Product $product,
        string $type,
        int $newStock,
        ?Model $reference = null,
        ?string $note = null,
        ?int $userId = null,
    ): StockLedger {
        $stockBefore = $product->stock;
        $qtyChange = $newStock - $stockBefore;

        $product->update(['stock' => $newStock]);

        return StockLedger::create([
            'product_id' => $product->id,
            'user_id' => $userId ?? Auth::id(),
            'type' => $type,
            'qty_change' => $qtyChange,
            'stock_before' => $stockBefore,
            'stock_after' => $newStock,
            'reference_type' => $reference ? $reference::class : null,
            'reference_id' => $reference?->getKey(),
            'note' => $note,
        ]);
    }
}
