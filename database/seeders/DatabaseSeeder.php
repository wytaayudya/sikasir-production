<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Distributor;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\StockLedger;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $catMinuman = Category::create(['name' => 'Minuman', 'description' => 'Air mineral, teh botol, sari buah, susu']);
        $catMakanan = Category::create(['name' => 'Makanan Ringan', 'description' => 'Snack, biskuit, mie instan']);
        $catSembako = Category::create(['name' => 'Sembako', 'description' => 'Beras, minyak goreng, gula, tepung']);
        $catKopiTeh = Category::create(['name' => 'Kopi & Teh', 'description' => 'Kopi sachet, kopi bubuk, teh celup']);

        $dist1 = Distributor::create([
            'name' => 'PT Sumber Makmur Jaya',
            'phone' => '021-5551234',
            'email' => 'order@sumbermakmur.test',
            'address' => 'Jl. Industri Raya No. 12, Jakarta',
        ]);

        $dist2 = Distributor::create([
            'name' => 'CV Distribusi Nusantara',
            'phone' => '021-5559876',
            'email' => 'sales@nusantara.test',
            'address' => 'Jl. Logistik No. 88, Bekasi',
        ]);

        $kasir = User::factory()->kasir()->create([
            'name' => 'Siti Aminah (Kasir & Admin)',
            'username' => 'kasir_admin',
            'email' => 'kasir@sikasir.test',
            'password' => Hash::make('Kasir@2026'),
        ]);

        User::factory()->distributor($dist1->id)->create([
            'name' => 'PT Sumber Makmur (Distributor)',
            'username' => 'distributor_makmur',
            'email' => 'order@sumbermakmur.test',
            'password' => Hash::make('Distributor@2026'),
        ]);

        $products = [
            ['barcode' => 'MN-001', 'name' => 'Aqua Botol 600ml', 'category_id' => $catMinuman->id, 'distributor_id' => $dist1->id, 'buy_price' => 2500, 'sell_price' => 4000, 'stock' => 48, 'min_stock' => 12, 'unit' => 'btl'],
            ['barcode' => 'MN-002', 'name' => 'Teh Botol Sosro 450ml', 'category_id' => $catMinuman->id, 'distributor_id' => $dist1->id, 'buy_price' => 4200, 'sell_price' => 6000, 'stock' => 30, 'min_stock' => 10, 'unit' => 'btl'],
            ['barcode' => 'MK-001', 'name' => 'Indomie Goreng Original', 'category_id' => $catMakanan->id, 'distributor_id' => $dist2->id, 'buy_price' => 2700, 'sell_price' => 3500, 'stock' => 80, 'min_stock' => 20, 'unit' => 'bks'],
            ['barcode' => 'MK-002', 'name' => 'Chitato Sapi Panggang 68g', 'category_id' => $catMakanan->id, 'distributor_id' => $dist2->id, 'buy_price' => 8500, 'sell_price' => 11500, 'stock' => 18, 'min_stock' => 5, 'unit' => 'bks'],
            ['barcode' => 'SB-001', 'name' => 'Minyak Goreng Bimoli 1L', 'category_id' => $catSembako->id, 'distributor_id' => $dist1->id, 'buy_price' => 16000, 'sell_price' => 19500, 'stock' => 14, 'min_stock' => 6, 'unit' => 'pch'],
            ['barcode' => 'SB-002', 'name' => 'Gula Pasir Gulaku 1kg', 'category_id' => $catSembako->id, 'distributor_id' => $dist1->id, 'buy_price' => 15000, 'sell_price' => 18000, 'stock' => 4, 'min_stock' => 5, 'unit' => 'bks'],
            ['barcode' => 'KP-001', 'name' => 'Kopi Kapal Api Special 165g', 'category_id' => $catKopiTeh->id, 'distributor_id' => $dist2->id, 'buy_price' => 14500, 'sell_price' => 18500, 'stock' => 22, 'min_stock' => 6, 'unit' => 'bks'],
        ];

        $seededProducts = [];
        foreach ($products as $data) {
            $product = Product::create($data);
            $seededProducts[] = $product;
            StockLedger::create([
                'product_id' => $product->id,
                'user_id' => $kasir->id,
                'type' => 'initial',
                'qty_change' => $product->stock,
                'stock_before' => 0,
                'stock_after' => $product->stock,
                'reference_type' => Product::class,
                'reference_id' => $product->id,
                'note' => 'Stok awal sistem',
            ]);
        }

        // Contoh 1 permintaan supply untuk PT Sumber Makmur Jaya
        $gula = $seededProducts[5];
        $aqua = $seededProducts[0];
        $po = PurchaseOrder::create([
            'po_number' => 'PO-20261201-0001',
            'distributor_id' => $dist1->id,
            'created_by' => $kasir->id,
            'status' => 'pending',
            'total_amount' => ($gula->buy_price * 20) + ($aqua->buy_price * 24),
            'notes' => 'Stok gula menipis, mohon dikirim secepatnya',
        ]);
        PurchaseOrderItem::create([
            'purchase_order_id' => $po->id,
            'product_id' => $gula->id,
            'qty_ordered' => 20,
            'buy_price' => $gula->buy_price,
            'subtotal' => $gula->buy_price * 20,
        ]);
        PurchaseOrderItem::create([
            'purchase_order_id' => $po->id,
            'product_id' => $aqua->id,
            'qty_ordered' => 24,
            'buy_price' => $aqua->buy_price,
            'subtotal' => $aqua->buy_price * 24,
        ]);

        $this->call(AdminUserSeeder::class);
    }
}
