<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $kebersihanCategoryIds = DB::table('categories')
            ->whereRaw('LOWER(name) = ?', ['kebersihan'])
            ->pluck('id')
            ->all();

        $nonFbProducts = DB::table('products')
            ->where(function ($query) use ($kebersihanCategoryIds) {
                if (! empty($kebersihanCategoryIds)) {
                    $query->whereIn('category_id', $kebersihanCategoryIds)
                        ->orWhereRaw('LOWER(name) LIKE ?', ['%lifebuoy%']);
                } else {
                    $query->whereRaw('LOWER(name) LIKE ?', ['%lifebuoy%']);
                }
            })
            ->get();

        foreach ($nonFbProducts as $product) {
            $hasTransactions = DB::table('transaction_items')->where('product_id', $product->id)->exists();
            $hasPurchaseOrders = DB::table('purchase_order_items')->where('product_id', $product->id)->exists();

            if (! $hasTransactions && ! $hasPurchaseOrders) {
                DB::table('stock_ledgers')->where('product_id', $product->id)->delete();
                DB::table('price_change_requests')->where('product_id', $product->id)->delete();
                DB::table('stock_adjustment_requests')->where('product_id', $product->id)->delete();
                DB::table('products')->where('id', $product->id)->delete();
            } else {
                // Keep historical foreign-key integrity intact while removing from F&B categories & active POS
                DB::table('products')->where('id', $product->id)->update([
                    'category_id' => null,
                    'is_active' => false,
                ]);
            }
        }

        if (! empty($kebersihanCategoryIds)) {
            DB::table('categories')->whereIn('id', $kebersihanCategoryIds)->delete();
        }
    }

    public function down(): void
    {
        // Non-destructive cleanup; no automatic re-insertion of non-F&B data.
    }
};
