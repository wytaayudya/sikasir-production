<?php

namespace Tests\Feature;

use App\Mail\DistributorRestockMail;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Distributor;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\StockLedger;
use App\Models\Transaction;
use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use LogicException;
use Tests\TestCase;

class SiKasirFeatureTest extends TestCase
{
    use RefreshDatabase;

    private User $kasir;

    private User $distributorUser;

    private Category $category;

    private Distributor $distributor;

    private Distributor $otherDistributor;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->category = Category::create(['name' => 'Minuman']);
        $this->distributor = Distributor::create(['name' => 'PT Sumber Makmur']);
        $this->otherDistributor = Distributor::create(['name' => 'CV Nusantara']);

        $this->kasir = User::factory()->kasir()->create([
            'name' => 'Siti Kasir',
            'username' => 'kasir_admin',
            'password' => Hash::make('Kasir@2026'),
        ]);

        $this->distributorUser = User::factory()->distributor($this->distributor->id)->create([
            'name' => 'PT Sumber Makmur',
            'username' => 'distributor_makmur',
            'password' => Hash::make('Distributor@2026'),
        ]);

        $this->product = Product::create([
            'category_id' => $this->category->id,
            'distributor_id' => $this->distributor->id,
            'barcode' => '8991002101011',
            'name' => 'Teh Botol 450ml',
            'buy_price' => 4000,
            'sell_price' => 6000,
            'stock' => 20,
            'min_stock' => 5,
            'unit' => 'btl',
            'is_active' => true,
        ]);
    }

    public function test_users_authenticate_using_username_and_redirect_by_role(): void
    {
        $this->post('/login', [
            'username' => 'kasir_admin',
            'password' => 'Kasir@2026',
        ])->assertRedirect(route('pos.index'));

        $this->post('/logout');

        // Distributor role has been removed from login access
        $this->post('/login', [
            'username' => 'distributor_makmur',
            'password' => 'Distributor@2026',
        ])->assertRedirect(route('login'))
            ->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    public function test_distributor_cannot_access_kasir_or_admin_pages(): void
    {
        $this->actingAs($this->distributorUser);

        $this->get(route('kasir.dashboard'))->assertForbidden();
        $this->get(route('pos.index'))->assertForbidden();
        $this->get(route('products.index'))->assertForbidden();
        $this->get(route('reports.index'))->assertForbidden();
        $this->get(route('audit-logs.index'))->assertForbidden();
        $this->get(route('users.index'))->assertForbidden();
    }

    public function test_kasir_cannot_access_distributor_portal(): void
    {
        $this->actingAs($this->kasir);

        $this->get(route('distributor.dashboard'))->assertForbidden();
    }

    public function test_kasir_has_full_admin_rights_for_product_price_opname_reports_and_users(): void
    {
        $this->actingAs($this->kasir);

        // Update product & price directly
        $this->put(route('products.update', $this->product), [
            'barcode' => $this->product->barcode,
            'name' => 'Teh Botol 450ml Baru',
            'category_id' => $this->category->id,
            'distributor_id' => $this->distributor->id,
            'buy_price' => 4500,
            'sell_price' => 7500,
            'min_stock' => 8,
            'unit' => 'btl',
        ])->assertRedirect();

        $this->product->refresh();
        $this->assertSame('Teh Botol 450ml Baru', $this->product->name);
        $this->assertSame(7500, $this->product->sell_price);

        // POS uses updated price and calculates change (requires open shift first)
        $this->post(route('shifts.open'), ['opening_cash' => 100000])->assertRedirect();

        $this->post(route('pos.checkout'), [
            'action' => 'pay',
            'payment_method' => 'tunai',
            'paid_amount' => 20000,
            'items' => [
                ['product_id' => $this->product->id, 'qty' => 2],
            ],
        ])->assertRedirect();

        $trx = Transaction::latest('id')->firstOrFail();
        $this->assertSame(15000, $trx->total_amount);
        $this->assertSame(5000, $trx->change_amount);

        // Stock opname applies directly and records ledger
        $this->post(route('opname.store'), [
            'product_id' => $this->product->id,
            'physical_stock' => 15,
            'reason' => '3 botol rusak',
        ])->assertRedirect();

        $this->assertSame(15, $this->product->fresh()->stock);
        $ledger = StockLedger::where('type', 'opname')->firstOrFail();
        $this->assertSame(18, $ledger->stock_before);
        $this->assertSame(15, $ledger->stock_after);
        $this->assertSame(-3, $ledger->qty_change);

        // Kasir can access Dashboard, Reports, Audit Logs, and User management
        $this->get(route('kasir.dashboard'))->assertOk()->assertSee('Perubahan Terbaru');
        $this->get(route('distributors.index'))->assertOk();
        $this->get(route('receiving.index'))->assertOk();
        $this->get(route('opname.index'))->assertOk();
        $this->get(route('shifts.index'))->assertOk();
        $this->get(route('reports.index'))->assertOk()->assertSee($trx->invoice_number);
        $this->get(route('audit-logs.index'))->assertOk();
        $this->get(route('users.index'))->assertOk();

        // Kasir can create another kasir account (distributor role removed from user management)
        $this->post(route('users.store'), [
            'name' => 'Kasir Shift Sore',
            'username' => 'kasir_sore',
            'password' => 'KasirSore@2026',
            'role' => 'kasir',
            'access_scope' => 'pos',
        ])->assertRedirect();

        $this->assertDatabaseHas('users', [
            'username' => 'kasir_sore',
            'role' => 'kasir',
            'access_scope' => 'pos',
            'distributor_id' => null,
        ]);
    }

    public function test_distributor_can_view_and_process_own_supply_requests_only(): void
    {
        // Kasir creates PO for PT Sumber Makmur and another for CV Nusantara
        $this->actingAs($this->kasir)
            ->post(route('receiving.po.store'), [
                'distributor_id' => $this->distributor->id,
                'notes' => 'Mohon kirim besok pagi',
                'items' => [
                    ['product_id' => $this->product->id, 'qty_ordered' => 15],
                ],
            ])
            ->assertRedirect();

        $ownPo = PurchaseOrder::where('distributor_id', $this->distributor->id)->firstOrFail();

        $otherPo = PurchaseOrder::create([
            'po_number' => 'PO-OTHER-001',
            'distributor_id' => $this->otherDistributor->id,
            'created_by' => $this->kasir->id,
            'status' => 'pending',
            'total_amount' => 40000,
        ]);

        // Distributor sees own PO with quantity needed, cannot see/approve other distributor's PO
        $this->actingAs($this->distributorUser)
            ->get(route('distributor.dashboard'))
            ->assertOk()
            ->assertSee($ownPo->po_number)
            ->assertSee('15 btl')
            ->assertDontSee($otherPo->po_number);

        $this->actingAs($this->distributorUser)
            ->post(route('distributor.supply.approve', $otherPo))
            ->assertForbidden();

        // Distributor approves own PO
        $this->actingAs($this->distributorUser)
            ->post(route('distributor.supply.approve', $ownPo), [
                'catatan' => 'Dikirim hari ini',
            ])
            ->assertRedirect();

        $this->assertSame('approved', $ownPo->fresh()->status);

        // Kasir receives goods -> stock increases by 15
        $this->actingAs($this->kasir)
            ->post(route('receiving.po.receive', $ownPo))
            ->assertRedirect();

        $this->assertSame('received', $ownPo->fresh()->status);
        $this->assertSame(35, $this->product->fresh()->stock);
    }

    public function test_kasir_cannot_delete_product_with_transaction_history_and_audit_log_is_immutable(): void
    {
        $this->actingAs($this->kasir)
            ->post(route('shifts.open'), ['opening_cash' => 100000])
            ->assertRedirect();

        $this->actingAs($this->kasir)
            ->post(route('pos.checkout'), [
                'action' => 'pay',
                'payment_method' => 'tunai',
                'paid_amount' => 6000,
                'items' => [
                    ['product_id' => $this->product->id, 'qty' => 1],
                ],
            ])
            ->assertRedirect();

        $this->actingAs($this->kasir)
            ->delete(route('products.destroy', $this->product))
            ->assertRedirect();

        $this->assertDatabaseHas('products', ['id' => $this->product->id]);

        $this->actingAs($this->kasir)
            ->patch(route('products.toggle', $this->product))
            ->assertRedirect();

        $this->assertFalse($this->product->fresh()->is_active);

        $log = AuditLog::firstOrFail();
        $this->expectException(LogicException::class);
        $log->update(['description' => 'Diubah']);
    }

    public function test_pos_page_renders_collapsible_sidebar_and_payment_modal(): void
    {
        $this->actingAs($this->kasir)
            ->get(route('pos.index'))
            ->assertOk()
            ->assertSee('Katalog Produk')
            ->assertSee('Keranjang Belanja')
            ->assertSee('Proses Bayar')
            ->assertSee('Transaksi Hold')
            ->assertSee('Uang Bayar (Tunai)')
            ->assertSee('tabular-nums');

        $this->actingAs($this->kasir)
            ->get(route('products.index'))
            ->assertOk()
            ->assertSee('Manajemen Produk')
            ->assertSee('Tambah Produk Baru')
            ->assertSee('tabular-nums');

        // Shift open & close without actual_cash input
        $this->actingAs($this->kasir)
            ->post(route('shifts.open'), ['opening_cash' => 200000])
            ->assertRedirect();

        $this->actingAs($this->kasir)
            ->post(route('shifts.close'), ['notes' => 'Shift selesai'])
            ->assertRedirect();

        $this->assertDatabaseHas('cashier_shifts', [
            'cashier_id' => $this->kasir->id,
            'status' => 'closed',
            'opening_cash' => 200000,
            'expected_cash' => 200000,
        ]);
    }

    public function test_kasir_role_separates_pos_and_admin_access_scopes(): void
    {
        // 1. Kasir with 'both' access sees separate menus per workspace + switcher
        $this->actingAs($this->kasir)
            ->get(route('pos.index'))
            ->assertOk()
            ->assertSee('Mode POS')
            ->assertSee('Tutup Kasir')
            ->assertSee('Admin Toko')
            ->assertDontSee('Audit Log');

        $this->actingAs($this->kasir)
            ->get(route('kasir.dashboard'))
            ->assertOk()
            ->assertSee('Mode Admin Toko')
            ->assertSee('Audit Log')
            ->assertSee('Kasir (POS)')
            ->assertDontSee('Tutup Kasir');

        // 2. Kasir with 'pos' access only -> redirects to /pos, blocked from Admin routes
        $kasirPosOnly = User::factory()->kasir('pos')->create([
            'username' => 'kasir_pos_only',
            'password' => Hash::make('KasirPos@2026'),
        ]);

        $this->post('/logout');
        $this->post('/login', [
            'username' => 'kasir_pos_only',
            'password' => 'KasirPos@2026',
        ])->assertRedirect(route('pos.index'));

        $this->actingAs($kasirPosOnly)
            ->get(route('pos.index'))
            ->assertOk()
            ->assertDontSee('Admin Toko');

        $this->actingAs($kasirPosOnly)->get(route('shifts.index'))->assertOk();
        $this->actingAs($kasirPosOnly)->get(route('kasir.dashboard'))->assertForbidden();
        $this->actingAs($kasirPosOnly)->get(route('products.index'))->assertForbidden();
        $this->actingAs($kasirPosOnly)->get(route('reports.index'))->assertForbidden();
        $this->actingAs($kasirPosOnly)->get(route('users.index'))->assertForbidden();

        // 3. Kasir with 'admin' access only -> redirects to /dashboard, blocked from POS & Shifts
        $kasirAdminOnly = User::factory()->kasir('admin')->create([
            'username' => 'kasir_admin_only',
            'password' => Hash::make('KasirAdm@2026'),
        ]);

        $this->post('/logout');
        $this->post('/login', [
            'username' => 'kasir_admin_only',
            'password' => 'KasirAdm@2026',
        ])->assertRedirect(route('kasir.dashboard'));

        $this->actingAs($kasirAdminOnly)
            ->get(route('kasir.dashboard'))
            ->assertOk()
            ->assertDontSee('Kasir (POS)');

        $this->actingAs($kasirAdminOnly)->get(route('products.index'))->assertOk();
        $this->actingAs($kasirAdminOnly)->get(route('pos.index'))->assertForbidden();
        $this->actingAs($kasirAdminOnly)->get(route('shifts.index'))->assertForbidden();
    }

    public function test_login_page_redesign_preserves_fields_and_local_seeder_buttons(): void
    {
        // In non-local environment (testing/production), autofill seeder buttons are hidden
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('UMKM TJSL')
            ->assertSee('Kelola kasir &amp; operasional UMKM lebih cepat', false)
            ->assertSee('Transaksi cepat &amp; akurat', false)
            ->assertSee('Pantau stok produk real-time', false)
            ->assertSee('Laporan harian otomatis', false)
            ->assertSee('Selamat datang kembali')
            ->assertSee('Lupa kata sandi?')
            ->assertSee('© 2026 PT POS Indonesia · UMKM TJSL v1.0')
            ->assertSee('name="username"', false)
            ->assertSee('name="password"', false)
            ->assertSee('name="remember"', false)
            ->assertDontSee('SiKasir')
            ->assertDontSee('roleTabDistributor')
            ->assertDontSee('Isi otomatis Kasir')
            ->assertDontSee('Isi otomatis Distributor');

        // In local environment, only Kasir autofill button appears
        $this->app->detectEnvironment(fn () => 'local');
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Isi otomatis Kasir')
            ->assertDontSee('Isi otomatis Distributor');

        $this->app->detectEnvironment(fn () => 'testing');

        // Invalid login renders Indonesian error and shake animation class
        $response = $this->followingRedirects()->post(route('login.attempt'), [
            'username' => 'kasir_admin',
            'password' => 'salah_banget',
        ]);

        $response->assertOk()
            ->assertSee('Username atau kata sandi salah.')
            ->assertSee('login-shake');
    }

    public function test_admin_role_login_dashboard_isolation_role_hint_and_audit_logs(): void
    {
        $this->seed(AdminUserSeeder::class);

        $this->assertDatabaseHas('users', [
            'username' => 'admin_laporan',
            'role' => 'admin',
        ]);
        // Existing accounts untouched
        $this->assertDatabaseHas('users', ['username' => 'kasir_admin', 'role' => 'kasir']);
        $this->assertDatabaseHas('users', ['username' => 'distributor_makmur', 'role' => 'distributor']);

        // /login has subtle footer link to /admin/login, no Admin pill, and role_hint hidden field
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Masuk sebagai Admin')
            ->assertSee(route('admin.login'))
            ->assertSee('name="role_hint"', false);

        // /admin/login renders Portal Admin & Laporan without role pills
        $this->get(route('admin.login'))
            ->assertOk()
            ->assertSee('Portal Admin &amp; Laporan', false)
            ->assertDontSee('roleTabKasir')
            ->assertDontSee('Isi otomatis Admin');

        // role_hint mismatch with valid password rejects with "Akun ini bukan akun [Peran]"
        $this->followingRedirects()->post(route('login.attempt'), [
            'username' => 'kasir_admin',
            'password' => 'Kasir@2026',
            'role_hint' => 'distributor',
        ])->assertOk()->assertSee('Akun ini bukan akun Distributor.');
        $this->assertGuest();

        $this->followingRedirects()->post(route('login.attempt'), [
            'username' => 'distributor_makmur',
            'password' => 'Distributor@2026',
            'role_hint' => 'kasir',
        ])->assertOk()->assertSee('Akun tidak memiliki akses masuk ke UMKM TJSL.');
        $this->assertGuest();

        // Wrong password with role_hint NEVER leaks username existence or role
        $this->followingRedirects()->post(route('login.attempt'), [
            'username' => 'kasir_admin',
            'password' => 'wrong_pass',
            'role_hint' => 'distributor',
        ])->assertOk()
            ->assertSee('Username atau kata sandi salah.')
            ->assertDontSee('Akun ini bukan akun');

        // Kasir cannot log in on /admin/login or access /admin/dashboard
        $this->followingRedirects()->post(route('admin.login.attempt'), [
            'username' => 'kasir_admin',
            'password' => 'Kasir@2026',
        ])->assertOk()->assertSee('Akun ini bukan akun Admin.');
        $this->assertGuest();

        $this->actingAs($this->kasir)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($this->distributorUser)->get(route('admin.dashboard'))->assertForbidden();

        // Failed admin login recorded in audit_logs
        $this->post('/logout');
        $this->followingRedirects()->post(route('admin.login.attempt'), [
            'username' => 'admin_laporan',
            'password' => 'Salah@2026',
        ])->assertOk()->assertSee('Username atau kata sandi salah.');

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'auth.admin_login_failed',
        ]);

        // Successful admin login redirects to /admin/dashboard, records audit log, and blocks kasir/distributor routes
        $this->post(route('admin.login.attempt'), [
            'username' => 'admin_laporan',
            'password' => 'Admin@2026',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'auth.admin_login',
        ]);

        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Omzet Hari Ini')
            ->assertSee('Jumlah Transaksi')
            ->assertSee('Stok Menipis')
            ->assertSee('PO Pending')
            ->assertSee('Audit Log Terbaru');

        $this->get(route('pos.index'))->assertForbidden();
        $this->get(route('distributor.dashboard'))->assertForbidden();
    }

    public function test_kasir_requires_open_shift_for_pos_must_close_shift_before_logout_and_login_shows_success_modal(): void
    {
        // 1. Login as kasir shows "Berhasil" + "Selamat datang kembali, Siti Kasir." popup & banner on /pos
        $this->followingRedirects()->post(route('login.attempt'), [
            'username' => 'kasir_admin',
            'password' => 'Kasir@2026',
            'role_hint' => 'kasir',
        ])->assertOk()
            ->assertSee('Berhasil')
            ->assertSee('Selamat datang kembali, Siti Kasir.')
            ->assertSee('Kasir Belum Dibuka')
            ->assertSee('Buka Kasir');

        // 2. Kasir cannot add to cart or checkout POS before opening shift
        $this->post(route('pos.cart.add'), [
            'product_id' => $this->product->id,
            'qty' => 1,
        ])->assertRedirect(route('pos.index'))
            ->assertSessionHas('error');

        $this->post(route('pos.checkout'), [
            'action' => 'pay',
            'payment_method' => 'tunai',
            'paid_amount' => 10000,
            'items' => [['product_id' => $this->product->id, 'qty' => 1]],
        ])->assertRedirect(route('pos.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('cashier_shifts', 0);
        $this->assertDatabaseCount('transactions', 0);

        // 3. Open cashier shift from POS -> POS unlocks and checkout works
        $this->post(route('shifts.open'), [
            'opening_cash' => 200000,
            'redirect_to' => 'pos',
        ])->assertRedirect(route('pos.index'));

        $this->get(route('pos.index'))
            ->assertOk()
            ->assertDontSee('Kasir Belum Dibuka')
            ->assertSee('Shift Aktif');

        $this->post(route('pos.cart.add'), [
            'product_id' => $this->product->id,
            'qty' => 1,
        ])->assertRedirect();

        $this->post(route('pos.checkout'), [
            'action' => 'pay',
            'payment_method' => 'tunai',
            'paid_amount' => 10000,
        ])->assertRedirect();

        $this->assertDatabaseCount('transactions', 1);

        // 4. Kasir with open shift cannot logout until Tutup Kasir is done
        $this->post(route('logout'))
            ->assertRedirect(route('shifts.index'))
            ->assertSessionHas('error');

        $this->assertAuthenticated();

        // 5. After Tutup Kasir, shift closes and logout succeeds
        $this->post(route('shifts.close'), ['notes' => 'Shift ditutup'])
            ->assertRedirect();

        $this->assertDatabaseHas('cashier_shifts', [
            'cashier_id' => $this->kasir->id,
            'status' => 'closed',
        ]);

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();

        // 6. Distributor login is rejected cleanly
        $this->followingRedirects()->post(route('login.attempt'), [
            'username' => 'distributor_makmur',
            'password' => 'Distributor@2026',
            'role_hint' => 'kasir',
        ])->assertOk()
            ->assertSee('Akun tidak memiliki akses masuk ke UMKM TJSL.');
        $this->assertGuest();

        // 7. Admin login also shows "Berhasil" + "Selamat datang kembali, ..." + UMKM TJSL branding
        $this->seed(AdminUserSeeder::class);
        $this->followingRedirects()->post(route('admin.login.attempt'), [
            'username' => 'admin_laporan',
            'password' => 'Admin@2026',
        ])->assertOk()
            ->assertSee('Berhasil')
            ->assertSee('Selamat datang kembali,');
    }

    public function test_product_form_uses_hpp_without_initial_stock_and_autofills_sequential_category_barcode(): void
    {
        $makanan = Category::create(['name' => 'Makanan Ringan']);

        Product::create([
            'category_id' => $makanan->id,
            'barcode' => 'MK-001',
            'name' => 'Keripik Singkong',
            'buy_price' => 5000,
            'sell_price' => 8000,
            'stock' => 10,
            'min_stock' => 3,
            'unit' => 'bks',
            'is_active' => true,
        ]);

        Product::create([
            'category_id' => $makanan->id,
            'barcode' => 'MK-002',
            'name' => 'Kacang Panggang',
            'buy_price' => 6000,
            'sell_price' => 9500,
            'stock' => 10,
            'min_stock' => 3,
            'unit' => 'bks',
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->kasir)
            ->get(route('products.index'))
            ->assertOk()
            ->assertSee('HPP (Rp) *')
            ->assertSee('Jumlah Stok')
            ->assertSee('id="addStockInput"', false)
            ->assertDontSee('Stok Awal')
            ->assertDontSee('Harga Beli')
            ->assertSee('data-next-barcode="MK-003"', false);

        // Order check in modal: Kategori -> Nama Produk -> Barcode
        $html = $response->getContent();
        $posCategory = strpos($html, 'id="addCategorySelect"');
        $posName = strpos($html, 'id="addProductNameInput"');
        $posBarcode = strpos($html, 'id="addBarcodeInput"');
        $this->assertNotFalse($posCategory);
        $this->assertNotFalse($posName);
        $this->assertNotFalse($posBarcode);
        $this->assertTrue($posCategory < $posName && $posName < $posBarcode);

        // Creating a product without explicit stock or barcode defaults stock to 0 and assigns MK-003
        $this->actingAs($this->kasir)
            ->post(route('products.store'), [
                'category_id' => $makanan->id,
                'name' => 'Wafer Coklat',
                'buy_price' => 3500,
                'sell_price' => 5000,
                'min_stock' => 5,
                'unit' => 'bks',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('products', [
            'category_id' => $makanan->id,
            'name' => 'Wafer Coklat',
            'barcode' => 'MK-003',
            'buy_price' => 3500,
            'stock' => 0,
        ]);

        // Next suggestion increments to MK-004 and submitting stock=25 adds that quantity + StockLedger
        $this->actingAs($this->kasir)
            ->get(route('products.index'))
            ->assertOk()
            ->assertSee('data-next-barcode="MK-004"', false);

        $this->actingAs($this->kasir)
            ->post(route('products.store'), [
                'category_id' => $makanan->id,
                'distributor_id' => $this->distributor->id,
                'name' => 'Biskuit Kelapa',
                'buy_price' => 4500,
                'sell_price' => 6500,
                'stock' => 25,
                'min_stock' => 5,
                'unit' => 'bks',
            ])
            ->assertRedirect();

        $biskuit = Product::where('barcode', 'MK-004')->firstOrFail();
        $this->assertSame(25, $biskuit->stock);
        $this->assertDatabaseHas('stock_ledgers', [
            'product_id' => $biskuit->id,
            'type' => 'initial',
            'qty_change' => 25,
            'stock_after' => 25,
        ]);
    }

    public function test_admin_toko_can_manage_distributors_list_and_send_po_email(): void
    {
        Mail::fake();

        $distWithEmail = Distributor::create([
            'name' => 'PT Pasok Sentosa',
            'phone' => '08123456789',
            'email' => 'pasok@sentosa.test',
            'address' => 'Jl. Logistik No. 10',
            'is_active' => true,
        ]);

        $distNoEmail = Distributor::create([
            'name' => 'CV Tanpa Email',
            'phone' => '08111111111',
            'email' => null,
            'is_active' => true,
        ]);

        // Admin Toko sidebar includes Distributor menu; /distributors shows Buat PO shortcut without standalone Kirim Email
        $this->actingAs($this->kasir)
            ->get(route('kasir.dashboard'))
            ->assertOk()
            ->assertSee(route('distributors.index'));

        $this->actingAs($this->kasir)
            ->get(route('distributors.index'))
            ->assertOk()
            ->assertSee('Daftar &amp; Pengelolaan Distributor', false)
            ->assertSee('PT Pasok Sentosa')
            ->assertSee('pasok@sentosa.test')
            ->assertSee('Buat PO')
            ->assertSee(route('receiving.index', ['distributor_id' => $distWithEmail->id]), false)
            ->assertDontSee('Kirim Email');

        // Clicking Buat PO opens /receiving with distributor pre-selected
        $this->actingAs($this->kasir)
            ->get(route('receiving.index', ['distributor_id' => $distWithEmail->id]))
            ->assertOk()
            ->assertSee('Buat PO (Status Pending)')
            ->assertSee('value="'.$distWithEmail->id.'" selected', false);

        // Create PO -> saved as pending -> appears on /receiving with Kirim Email PO & Salin Pesanan
        $this->actingAs($this->kasir)
            ->post(route('receiving.po.store'), [
                'distributor_id' => $distWithEmail->id,
                'notes' => 'Mohon kirim besok pagi pukul 09.00 WIB.',
                'items' => [
                    [
                        'product_id' => $this->product->id,
                        'qty_ordered' => 25,
                    ],
                ],
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $po = PurchaseOrder::where('distributor_id', $distWithEmail->id)->latest('id')->firstOrFail();
        $this->assertSame('pending', $po->status);

        $this->actingAs($this->kasir)
            ->get(route('receiving.index'))
            ->assertOk()
            ->assertSee($po->po_number)
            ->assertSee('Kirim Email PO')
            ->assertSee('Salin Pesanan');

        // Send PO email directly from PO card
        $this->actingAs($this->kasir)
            ->post(route('receiving.po.send-email', $po))
            ->assertRedirect()
            ->assertSessionHas('success');

        Mail::assertSent(DistributorRestockMail::class, function (DistributorRestockMail $mail) use ($distWithEmail, $po) {
            return $mail->hasTo('pasok@sentosa.test')
                && $mail->distributor->id === $distWithEmail->id
                && $mail->poNumber === $po->po_number
                && count($mail->items) === 1
                && $mail->items[0]['qty'] === 25;
        });

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'po.email_sent',
            'auditable_id' => $po->id,
        ]);

        // PO whose distributor has no email fails cleanly
        $poNoEmail = PurchaseOrder::create([
            'po_number' => 'PO-NOEMAIL-001',
            'distributor_id' => $distNoEmail->id,
            'created_by' => $this->kasir->id,
            'status' => 'pending',
            'total_amount' => 40000,
        ]);

        Mail::fake();
        $this->actingAs($this->kasir)
            ->post(route('receiving.po.send-email', $poNoEmail))
            ->assertRedirect()
            ->assertSessionHas('error');

        Mail::assertNothingSent();

        // POS-only kasir cannot send PO email
        $kasirPosOnly = User::factory()->kasir('pos')->create([
            'username' => 'kasir_pos_only_dist',
            'password' => Hash::make('KasirPos@2026'),
        ]);

        $this->actingAs($kasirPosOnly)
            ->post(route('receiving.po.send-email', $po))
            ->assertForbidden();
    }

    public function test_product_delete_button_and_lock_reason_are_consistent_across_relations(): void
    {
        // 1. Clean product without transaction, PO, or stock mutation shows Hapus and can be deleted
        $cleanProduct = Product::create([
            'category_id' => $this->category->id,
            'barcode' => 'MN-901',
            'name' => 'Produk Bersih Hapus',
            'buy_price' => 3000,
            'sell_price' => 5000,
            'stock' => 0,
            'min_stock' => 2,
            'unit' => 'pcs',
            'is_active' => true,
        ]);

        // 2. Product linked to Purchase Order shows lock indicator and cannot be deleted
        $poProduct = Product::create([
            'category_id' => $this->category->id,
            'distributor_id' => $this->distributor->id,
            'barcode' => 'MN-902',
            'name' => 'Produk Terikat PO',
            'buy_price' => 4000,
            'sell_price' => 6000,
            'stock' => 5,
            'min_stock' => 2,
            'unit' => 'pcs',
            'is_active' => true,
        ]);

        $po = PurchaseOrder::create([
            'po_number' => 'PO-LOCK-001',
            'distributor_id' => $this->distributor->id,
            'created_by' => $this->kasir->id,
            'status' => 'pending',
            'total_amount' => 40000,
        ]);
        \App\Models\PurchaseOrderItem::create([
            'purchase_order_id' => $po->id,
            'product_id' => $poProduct->id,
            'qty_ordered' => 10,
            'buy_price' => 4000,
            'subtotal' => 40000,
        ]);

        // 3. Product with opname/stock mutation also shows lock indicator and cannot be deleted
        $opnameProduct = Product::create([
            'category_id' => $this->category->id,
            'barcode' => 'MN-903',
            'name' => 'Produk Mutasi Opname',
            'buy_price' => 2000,
            'sell_price' => 3500,
            'stock' => 8,
            'min_stock' => 2,
            'unit' => 'pcs',
            'is_active' => true,
        ]);
        StockLedger::create([
            'product_id' => $opnameProduct->id,
            'user_id' => $this->kasir->id,
            'type' => 'opname',
            'qty_change' => -2,
            'stock_before' => 10,
            'stock_after' => 8,
            'note' => 'Penyesuaian opname',
        ]);

        $prodResponse = $this->actingAs($this->kasir)
            ->get(route('products.index'))
            ->assertOk()
            ->assertSee('Hapus Produk')
            ->assertSee('sk-btn-danger-3d')
            ->assertDontSee('Terkunci')
            ->assertSee('Nonaktifkan Produk')
            ->assertSee('Sudah memiliki riwayat penerimaan / PO')
            ->assertSee('Sudah memiliki riwayat mutasi stok');

        // Delete button must be inside the edit panel, not in the main row before it
        $prodHtml = $prodResponse->getContent();
        $cleanEditPos = strpos($prodHtml, 'id="edit-product-'.$cleanProduct->id.'"');
        $deletePos = strpos($prodHtml, 'Hapus Produk');
        $this->assertNotFalse($cleanEditPos);
        $this->assertNotFalse($deletePos);
        $this->assertTrue($deletePos > $cleanEditPos);

        // Locked products are rejected by destroy()
        $this->actingAs($this->kasir)
            ->delete(route('products.destroy', $poProduct))
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertDatabaseHas('products', ['id' => $poProduct->id]);

        $this->actingAs($this->kasir)
            ->delete(route('products.destroy', $opnameProduct))
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertDatabaseHas('products', ['id' => $opnameProduct->id]);

        // Clean product can be deleted permanently and writes immutable audit log
        $this->actingAs($this->kasir)
            ->delete(route('products.destroy', $cleanProduct))
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('products', ['id' => $cleanProduct->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'product.deleted']);
    }

    public function test_distributor_delete_and_toggle_live_inside_edit_panel(): void
    {
        $cleanDist = Distributor::create([
            'name' => 'CV Distributor Bersih',
            'phone' => '0812999888',
            'email' => 'bersih@dist.test',
            'is_active' => true,
        ]);

        // $this->distributor already has products from setUp()
        $resp = $this->actingAs($this->kasir)
            ->get(route('distributors.index'))
            ->assertOk()
            ->assertSee('Hapus Distributor')
            ->assertSee('Nonaktifkan Distributor')
            ->assertSee('Sudah memiliki relasi produk');

        $html = $resp->getContent();
        $cleanDistEditPos = strpos($html, 'id="edit-dist-'.$cleanDist->id.'"');
        $deleteDistPos = strpos($html, 'Hapus Distributor');
        $this->assertNotFalse($cleanDistEditPos);
        $this->assertNotFalse($deleteDistPos);
        $this->assertTrue($deleteDistPos > $cleanDistEditPos);

        // Toggle distributor inactive -> preserved on normal edit update
        $this->actingAs($this->kasir)
            ->patch(route('distributors.toggle', $this->distributor))
            ->assertRedirect();
        $this->assertFalse($this->distributor->fresh()->is_active);

        $this->actingAs($this->kasir)
            ->put(route('distributors.update', $this->distributor), [
                'name' => 'PT Sumber Makmur Update',
                'phone' => '021-5551234',
                'email' => 'order@sumbermakmur.test',
            ])
            ->assertRedirect();
        $this->assertFalse($this->distributor->fresh()->is_active);

        // Related distributor cannot be deleted
        $this->actingAs($this->kasir)
            ->delete(route('distributors.destroy', $this->distributor))
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertDatabaseHas('distributors', ['id' => $this->distributor->id]);

        // Clean distributor can be deleted
        $this->actingAs($this->kasir)
            ->delete(route('distributors.destroy', $cleanDist))
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('distributors', ['id' => $cleanDist->id]);
    }

    public function test_seeder_uses_only_food_beverage_categories_and_links_products_barcodes_to_distributors(): void
    {
        // Reset tables populated in setUp() so DatabaseSeeder runs cleanly from empty state
        StockLedger::query()->delete();
        Product::query()->delete();
        User::query()->delete();
        Distributor::query()->delete();
        Category::query()->delete();

        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        $this->assertDatabaseMissing('categories', ['name' => 'Kebersihan']);
        $this->assertDatabaseMissing('products', ['name' => 'Lifebuoy Sabun Cair 450ml']);

        $this->assertDatabaseHas('categories', ['name' => 'Minuman']);
        $this->assertDatabaseHas('categories', ['name' => 'Makanan Ringan']);
        $this->assertDatabaseHas('categories', ['name' => 'Sembako']);
        $this->assertDatabaseHas('categories', ['name' => 'Kopi & Teh']);

        $this->assertDatabaseHas('products', [
            'name' => 'Kopi Kapal Api Special 165g',
            'barcode' => 'KP-001',
        ]);

        // Every seeded product is linked to a distributor
        $this->assertSame(0, Product::whereNull('distributor_id')->count());

        $kasirSeeded = User::where('username', 'kasir_admin')->firstOrFail();
        $dist1 = Distributor::where('name', 'PT Sumber Makmur Jaya')->firstOrFail();
        $dist2 = Distributor::where('name', 'CV Distribusi Nusantara')->firstOrFail();

        // /distributors includes product & barcode modal and filtered email selection
        $this->actingAs($kasirSeeded)
            ->get(route('distributors.index'))
            ->assertOk()
            ->assertSee('distributorProductsModal')
            ->assertSee('MN-001')
            ->assertSee('MK-001')
            ->assertSee('KP-001');

        // /products can filter by distributor_id and displays distributor form selector
        $this->actingAs($kasirSeeded)
            ->get(route('products.index', ['distributor_id' => $dist2->id]))
            ->assertOk()
            ->assertSee('Indomie Goreng Original')
            ->assertDontSee('Aqua Botol 600ml');

        // /receiving embeds products & barcodes per distributor for auto-filtering
        $this->actingAs($kasirSeeded)
            ->get(route('receiving.index'))
            ->assertOk()
            ->assertSee('Produk &amp; Barcode dari Distributor Terpilih', false)
            ->assertSee($dist1->name)
            ->assertSee('SB-001');
    }
}
