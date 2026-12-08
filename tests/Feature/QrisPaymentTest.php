<?php

namespace Tests\Feature;

use App\Models\CashierShift;
use App\Models\Category;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class QrisPaymentTest extends TestCase
{
    use RefreshDatabase;

    private User $cashier;

    private User $otherCashier;

    private Product $product;

    private CashierShift $shift;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.midtrans.server_key' => 'qris-test-key']);
        $this->cashier = User::factory()->kasir()->create([
            'username' => 'qris-cashier',
            'password' => Hash::make('password'),
        ]);
        $this->otherCashier = User::factory()->kasir()->create([
            'username' => 'other-cashier',
            'password' => Hash::make('password'),
        ]);

        $category = Category::create(['name' => 'Minuman']);
        $this->product = Product::create([
            'category_id' => $category->id,
            'barcode' => '8991234567890',
            'name' => 'Air Mineral',
            'buy_price' => 3000,
            'sell_price' => 6000,
            'stock' => 10,
            'min_stock' => 2,
            'unit' => 'botol',
            'is_active' => true,
        ]);

        $this->shift = CashierShift::create([
            'cashier_id' => $this->cashier->id,
            'opened_at' => now(),
            'opening_cash' => 100000,
            'expected_cash' => 100000,
            'status' => 'open',
        ]);
    }

    public function test_qris_stays_pending_without_stock_cut_and_duplicate_webhook_is_idempotent(): void
    {
        $this->fakeCharge();
        $this->actingAs($this->cashier);

        $charge = $this->postJson(route('pos.checkout'), $this->checkoutData())
            ->assertOk()
            ->assertJsonPath('total_amount', 12000)
            ->assertJsonPath('qris_url', route('qris.image', Transaction::where('payment_method', 'qris')->firstOrFail()));

        $transaction = Transaction::where('payment_method', 'qris')->firstOrFail();
        $this->assertSame('pending', $transaction->payment_status);
        $this->assertSame(10, $this->product->fresh()->stock);
        $this->assertDatabaseHas('payment_status_logs', [
            'transaction_id' => $transaction->id,
            'from_status' => null,
            'to_status' => 'pending',
            'source' => 'cashier',
        ]);

        $notification = $this->notification($transaction, 'settlement');
        $this->postJson(route('webhooks.qris'), $notification)->assertOk();
        $this->postJson(route('webhooks.qris'), $notification)->assertOk();

        $this->assertSame('paid', $transaction->fresh()->payment_status);
        $this->assertSame(8, $this->product->fresh()->stock);
        $this->assertSame(12000, $this->shift->fresh()->total_qris_sales);
        $this->assertDatabaseCount('payment_status_logs', 2);
        Http::assertSentCount(1);
        $this->assertSame($transaction->id, $charge->json('transaction_id'));
    }

    public function test_invalid_webhook_signature_is_rejected_without_changing_payment(): void
    {
        $this->fakeCharge();
        $this->actingAs($this->cashier)->postJson(route('pos.checkout'), $this->checkoutData())->assertOk();
        $transaction = Transaction::where('payment_method', 'qris')->firstOrFail();
        $notification = $this->notification($transaction, 'settlement');
        $notification['signature_key'] = str_repeat('0', 128);

        $this->postJson(route('webhooks.qris'), $notification)->assertForbidden();

        $this->assertSame('pending', $transaction->fresh()->payment_status);
        $this->assertSame(10, $this->product->fresh()->stock);
        $this->assertDatabaseCount('payment_status_logs', 1);
    }

    public function test_other_cashier_cannot_read_qris_status(): void
    {
        $this->fakeCharge();
        $this->actingAs($this->cashier)->postJson(route('pos.checkout'), $this->checkoutData())->assertOk();
        $transaction = Transaction::where('payment_method', 'qris')->firstOrFail();

        $this->actingAs($this->otherCashier)
            ->getJson(route('qris.status', $transaction))
            ->assertForbidden();
    }

    public function test_qr_image_is_proxied_from_sandbox_and_browser_cannot_set_payment_status(): void
    {
        $this->fakeCharge();
        $this->actingAs($this->cashier)->postJson(route('pos.checkout'), $this->checkoutData())->assertOk();
        $transaction = Transaction::where('payment_method', 'qris')->firstOrFail();
        $this->assertSame('pending', $transaction->payment_status);

        Http::fake([
            'api.sandbox.midtrans.com/v2/*/qr-code' => Http::response('fake-image-bytes', 200, ['Content-Type' => 'image/png']),
        ]);

        $this->get(route('qris.image', $transaction))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png')
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertContent('fake-image-bytes');
    }

    public function test_expired_pending_qris_is_logged_without_cutting_stock(): void
    {
        $this->fakeCharge();
        $this->actingAs($this->cashier)->postJson(route('pos.checkout'), $this->checkoutData())->assertOk();
        $transaction = Transaction::where('payment_method', 'qris')->firstOrFail();
        $transaction->update(['qris_expires_at' => now()->subMinute()]);

        Artisan::call('payments:qris-expire');

        $this->assertSame('expired', $transaction->fresh()->payment_status);
        $this->assertSame(10, $this->product->fresh()->stock);
        $this->assertDatabaseHas('payment_status_logs', [
            'transaction_id' => $transaction->id,
            'from_status' => 'pending',
            'to_status' => 'expired',
            'source' => 'system',
        ]);
    }

    public function test_cashier_cancellation_uses_gateway_and_records_status_transition(): void
    {
        $this->fakeCharge();
        $this->actingAs($this->cashier)->postJson(route('pos.checkout'), $this->checkoutData())->assertOk();
        $transaction = Transaction::where('payment_method', 'qris')->firstOrFail();

        Http::fake([
            'api.sandbox.midtrans.com/v2/*/cancel' => Http::response([
                'order_id' => $transaction->gateway_ref,
                'gross_amount' => '12000.00',
                'transaction_status' => 'cancel',
            ]),
        ]);

        $this->postJson(route('qris.cancel', $transaction))
            ->assertOk()
            ->assertJsonPath('payment_status', 'cancelled');

        $this->assertSame(10, $this->product->fresh()->stock);
        $this->assertDatabaseHas('payment_status_logs', [
            'transaction_id' => $transaction->id,
            'from_status' => 'pending',
            'to_status' => 'cancelled',
            'source' => 'cashier',
        ]);
    }

    public function test_repeating_same_cart_reuses_the_existing_active_qr(): void
    {
        $this->fakeCharge();
        $this->actingAs($this->cashier);
        $first = $this->postJson(route('pos.checkout'), $this->checkoutData())->assertOk();
        $second = $this->postJson(route('pos.checkout'), $this->checkoutData())->assertOk();

        $this->assertSame($first->json('transaction_id'), $second->json('transaction_id'));
        Http::assertSentCount(1);
        $this->assertDatabaseCount('transactions', 1);
    }

    public function test_cashier_can_confirm_paid_status_through_server_side_gateway_check(): void
    {
        $this->fakeCharge();
        $this->actingAs($this->cashier)->postJson(route('pos.checkout'), $this->checkoutData())->assertOk();
        $transaction = Transaction::where('payment_method', 'qris')->firstOrFail();

        Http::fake([
            'api.sandbox.midtrans.com/v2/*/status' => Http::response([
                'order_id' => $transaction->gateway_ref,
                'gross_amount' => '12000.00',
                'transaction_status' => 'settlement',
            ]),
        ]);

        $this->postJson(route('qris.check', $transaction))
            ->assertOk()
            ->assertJsonPath('payment_status', 'paid');

        $this->assertSame(8, $this->product->fresh()->stock);
        $this->assertDatabaseHas('payment_status_logs', [
            'transaction_id' => $transaction->id,
            'from_status' => 'pending',
            'to_status' => 'paid',
            'source' => 'cashier',
        ]);
    }

    public function test_cashier_history_and_admin_payment_timeline_render(): void
    {
        $this->fakeCharge();
        $this->actingAs($this->cashier)->postJson(route('pos.checkout'), $this->checkoutData())->assertOk();
        $transaction = Transaction::where('payment_method', 'qris')->firstOrFail();

        $this->get(route('transactions.index'))->assertOk()->assertSee('Lihat QR');
        $this->get(route('transactions.qris', $transaction))->assertOk()->assertSee($transaction->invoice_number);

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)
            ->get(route('admin.payments.show', $transaction))
            ->assertOk()
            ->assertSee('Timeline Status Pembayaran')
            ->assertSee('PENDING');
    }

    private function checkoutData(): array
    {
        return [
            'action' => 'pay',
            'payment_method' => 'qris',
            'payment_status' => 'paid',
            'items' => [['product_id' => $this->product->id, 'qty' => 2]],
        ];
    }

    private function fakeCharge(): void
    {
        Http::fake([
            'api.sandbox.midtrans.com/v2/charge' => function (ClientRequest $request) {
                $orderId = $request->data()['transaction_details']['order_id'];

                return Http::response([
                    'order_id' => $orderId,
                    'transaction_status' => 'pending',
                    'actions' => [[
                        'name' => 'generate-qr-code',
                        'url' => 'https://api.sandbox.midtrans.com/v2/test/qr-code',
                    ]],
                ]);
            },
        ]);
    }

    private function notification(Transaction $transaction, string $status): array
    {
        $serverKey = config('services.midtrans.server_key');
        $grossAmount = number_format($transaction->total_amount, 2, '.', '');
        $statusCode = '200';

        return [
            'order_id' => $transaction->gateway_ref,
            'status_code' => $statusCode,
            'gross_amount' => $grossAmount,
            'transaction_status' => $status,
            'signature_key' => hash('sha512', $transaction->gateway_ref.$statusCode.$grossAmount.$serverKey),
        ];
    }
}
