<?php

namespace Tests\Feature;

use App\Mail\OrderInvoiceMail;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Services\DgePayService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MoneybagPaymentTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        Mail::fake();

        config(['services.moneybag.api_key' => 'test-key', 'services.moneybag.webhook_secret' => null, 'services.moneybag.mode' => 'live']);
        Setting::set('payment_moneybag_enabled', '1', 'payment', 'boolean');

        $this->user = User::factory()->create(['role' => 'user']);

        $category = Category::create(['name' => 'Gadgets', 'slug' => 'gadgets', 'status' => 'active']);
        $this->product = Product::create([
            'category_id' => $category->id,
            'name' => 'Router',
            'slug' => 'router',
            'price' => 500,
            'status' => 'active',
            'product_type' => 'physical',
            'shipping_charge' => 0,
            'stock_quantity' => 50,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function cart(): array
    {
        return ['cart_items' => [(string) $this->product->id => ['id' => $this->product->id, 'product_id' => $this->product->id, 'quantity' => 2]]];
    }

    protected function placeOrder(string $method): TestResponse
    {
        return $this->actingAs($this->user)->withSession($this->cart())->postJson(route('checkout.place'), [
            'customer_name' => 'Test Buyer',
            'customer_email' => 'buyer@example.com',
            'customer_phone' => '01711223344',
            'division' => 'Dhaka',
            'district' => 'Dhaka',
            'street_address' => 'House 1, Road 1',
            'payment_method' => $method,
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    protected function createOrder(array $overrides = []): Order
    {
        $order = Order::create($overrides + [
            'order_number' => 'ORD-261229-TEST',
            'user_id' => $this->user->id,
            'customer_name' => 'Test Buyer',
            'customer_email' => 'buyer@example.com',
            'customer_phone' => '01711223344',
            'division' => 'Dhaka',
            'district' => 'Dhaka',
            'street_address' => 'House 1, Road 1',
            'subtotal' => 1000,
            'total' => 1000,
            'payment_method' => 'moneybag',
            'payment_status' => 'unpaid',
            'order_status' => 'pending',
            'moneybag_session_id' => 'ses_1',
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $this->product->id,
            'title' => $this->product->name,
            'product_type' => 'physical',
            'unit_price' => 500,
            'quantity' => 2,
            'subtotal' => 1000,
        ]);

        return $order;
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    protected function fakeVerification(array $overrides = []): void
    {
        Http::fake(['api.moneybag.com.bd/api/v2/payments/verify/*' => Http::response([
            'success' => true,
            'data' => $overrides + [
                'transaction_id' => 'txn_1',
                'order_id' => 'ORD-261229-TEST',
                'verified' => true,
                'status' => 'SUCCESS',
                'amount' => '1000.00',
                'currency' => 'BDT',
                'payment_method' => 'bKash',
                'payment_reference_id' => 'REF1',
            ],
        ])]);
    }

    protected function returnFromGateway(string $result = 'success', string $transactionId = 'txn_1'): TestResponse
    {
        return $this->actingAs($this->user)->get(route('checkout.moneybag.return', ['result' => $result, 'transaction_id' => $transactionId, 'status' => 'SUCCESS']));
    }

    public function test_checkout_shows_only_enabled_gateways(): void
    {
        $checkout = fn () => $this->actingAs($this->user)->withSession($this->cart())->get(route('checkout'))->assertOk();

        $checkout()->assertSee('value="dgepay"', false)->assertSee('value="moneybag"', false);

        Setting::set('payment_dgepay_enabled', '0', 'payment', 'boolean');
        $checkout()->assertDontSee('value="dgepay"', false)->assertSee('value="moneybag"', false);

        Setting::set('payment_dgepay_enabled', '1', 'payment', 'boolean');
        Setting::set('payment_moneybag_enabled', '0', 'payment', 'boolean');
        $checkout()->assertSee('value="dgepay"', false)->assertDontSee('value="moneybag"', false);
    }

    public function test_disabled_gateways_are_rejected_by_the_server(): void
    {
        Setting::set('payment_moneybag_enabled', '0', 'payment', 'boolean');
        $this->placeOrder('moneybag')->assertStatus(422)->assertJsonValidationErrors('payment_method');

        Setting::set('payment_moneybag_enabled', '1', 'payment', 'boolean');
        Setting::set('payment_dgepay_enabled', '0', 'payment', 'boolean');
        $this->placeOrder('dgepay')->assertStatus(422)->assertJsonValidationErrors('payment_method');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_placing_an_order_creates_a_hosted_checkout(): void
    {
        Http::fake(['api.moneybag.com.bd/api/v2/payments/checkout' => Http::response([
            'success' => true,
            'data' => ['checkout_url' => 'https://pay.example/ses_9', 'session_id' => 'ses_9', 'expires_at' => '2027-01-01T00:00:00Z'],
        ])]);

        $this->placeOrder('moneybag')->assertOk()->assertJson(['success' => true, 'payment_url' => 'https://pay.example/ses_9']);

        $order = Order::sole();
        $this->assertSame('ses_9', $order->moneybag_session_id);
        $this->assertSame('unpaid', $order->payment_status);
        $this->assertNull($order->dgepay_unique_txn_id);

        Http::assertSent(fn (Request $request): bool => $request->hasHeader('X-Merchant-API-Key', 'test-key')
            && $request['order_id'] === $order->order_number
            && $request['order_amount'] === number_format((float) $order->total, 2, '.', '')
            && $request['currency'] === 'BDT'
            && $request['customer']['email'] === 'buyer@example.com'
            && $request['ipn_url'] === route('payment.moneybag.webhook'));
    }

    public function test_gateway_error_is_reported_and_order_stays_unpaid(): void
    {
        Http::fake(['*' => Http::response(['detail' => [['loc' => ['body', 'x'], 'msg' => 'bad', 'type' => 'value_error']]], 422)]);

        $this->placeOrder('moneybag')->assertStatus(400)->assertJson(['success' => false]);

        $this->assertSame('unpaid', Order::sole()->payment_status);
    }

    public function test_amount_below_moneybag_minimum_is_rejected_before_creating_an_order(): void
    {
        Setting::set('free_delivery_enabled', '1');
        $this->product->update(['price' => 2, 'product_type' => 'digital']);

        $this->placeOrder('moneybag')->assertStatus(422)->assertJson(['success' => false]);

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_verified_payment_is_fulfilled_exactly_once(): void
    {
        $order = $this->createOrder();
        $this->fakeVerification();

        $this->returnFromGateway()->assertRedirect(route('checkout.success', $order->id));
        $this->returnFromGateway()->assertRedirect(route('checkout.success', $order->id));
        $this->postJson(route('payment.moneybag.webhook'), ['transaction_id' => 'txn_1'])->assertOk();

        $order->refresh();
        $this->assertSame('paid', $order->payment_status);
        $this->assertSame('confirmed', $order->order_status);
        $this->assertSame('txn_1', $order->transaction_reference);
        $this->assertSame('bKash', $order->payment_channel);
        $this->assertSame(48, (int) $this->product->fresh()->stock_quantity);
        Mail::assertQueued(OrderInvoiceMail::class, 1);
    }

    /**
     * @param  array<string, mixed>  $verification
     */
    #[DataProvider('unacceptableVerifications')]
    public function test_payment_that_does_not_match_the_order_is_not_accepted(array $verification): void
    {
        $order = $this->createOrder();
        $this->fakeVerification($verification);

        $this->returnFromGateway()->assertRedirect(route('checkout'))->assertSessionHas('error');

        $this->assertSame('unpaid', $order->fresh()->payment_status);
        Mail::assertNothingQueued();
    }

    /**
     * @return array<string, array{array<string, mixed>}>
     */
    public static function unacceptableVerifications(): array
    {
        return [
            'lower amount' => [['amount' => '10.00']],
            'other currency' => [['currency' => 'USD']],
            'other order' => [['order_id' => 'ORD-SOMEONE-ELSE']],
            'not verified' => [['verified' => false]],
            'still pending' => [['verified' => false, 'status' => 'PENDING']],
        ];
    }

    public function test_unreachable_gateway_leaves_order_unpaid_and_webhook_asks_for_retry(): void
    {
        $order = $this->createOrder();
        Http::fake(['*' => Http::failedConnection()]);

        $this->returnFromGateway()->assertRedirect(route('checkout'))->assertSessionHas('error');
        $this->postJson(route('payment.moneybag.webhook'), ['transaction_id' => 'txn_1'])->assertStatus(503);

        $this->assertSame('unpaid', $order->fresh()->payment_status);
    }

    public function test_failed_attempt_is_recorded_but_never_overwrites_a_paid_order(): void
    {
        $order = $this->createOrder();
        $this->fakeVerification(['verified' => false, 'status' => 'FAILED']);

        $this->returnFromGateway('fail')->assertRedirect(route('checkout'));
        $this->assertSame('failed', $order->fresh()->payment_status);

        $order->update(['payment_status' => 'paid']);
        $this->returnFromGateway('fail');
        $this->assertSame('paid', $order->fresh()->payment_status);
    }

    public function test_cancel_without_transaction_shows_message_on_checkout(): void
    {
        $this->followingRedirects()->actingAs($this->user)->withSession($this->cart())
            ->get(route('checkout.moneybag.return', 'cancel'))
            ->assertOk()
            ->assertSee('Payment was cancelled');
    }

    public function test_payment_in_progress_completes_after_gateway_is_switched_off(): void
    {
        $order = $this->createOrder();
        $this->fakeVerification();
        Setting::set('payment_moneybag_enabled', '0', 'payment', 'boolean');

        $this->postJson(route('payment.moneybag.webhook'), ['transaction_id' => 'txn_1'])->assertOk();

        $this->assertSame('paid', $order->fresh()->payment_status);
    }

    public function test_webhook_signature_is_enforced_when_secret_is_set(): void
    {
        config(['services.moneybag.webhook_secret' => 'hook-secret']);
        $order = $this->createOrder();
        $this->fakeVerification();
        $body = json_encode(['data' => ['transaction_id' => 'txn_1']]);

        $send = fn (int $time, string $secret) => $this->call('POST', route('payment.moneybag.webhook'), server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_WEBHOOK_TIMESTAMP' => (string) $time,
            'HTTP_X_WEBHOOK_SIGNATURE' => 'sha256='.hash_hmac('sha256', $time.'.'.$body, $secret),
        ], content: $body);

        $this->postJson(route('payment.moneybag.webhook'), ['transaction_id' => 'txn_1'])->assertStatus(401);
        $send(time(), 'wrong-secret')->assertStatus(401);
        $send(time() - 200000, 'hook-secret')->assertStatus(401);
        $this->assertSame('unpaid', $order->fresh()->payment_status);
        Http::assertNothingSent();

        $send(time(), 'hook-secret')->assertOk();
        $this->assertSame('paid', $order->fresh()->payment_status);
    }

    public function test_malformed_transaction_id_is_never_sent_to_the_gateway(): void
    {
        $this->returnFromGateway('success', '../checkout')->assertRedirect(route('checkout'));

        Http::assertNothingSent();
    }

    public function test_repeated_dgepay_callback_does_not_fulfil_twice(): void
    {
        $order = $this->createOrder(['payment_method' => 'dgepay', 'moneybag_session_id' => null, 'dgepay_unique_txn_id' => 'DG1']);
        $this->mock(DgePayService::class, function ($mock): void {
            $mock->shouldReceive('getTransactionStatus')->once()->andReturn(['success' => true, 'data' => ['status_code' => '3', 'txn_number' => 'T1']]);
        });

        $this->get(route('checkout.dgepay.callback', ['unique_txn_id' => 'DG1']))->assertRedirect(route('checkout.success', $order->id));
        $this->get(route('checkout.dgepay.callback', ['unique_txn_id' => 'DG1']))->assertRedirect(route('checkout.success', $order->id));

        $this->assertSame(48, (int) $this->product->fresh()->stock_quantity);
        Mail::assertQueued(OrderInvoiceMail::class, 1);
    }

    public function test_paid_moneybag_order_appears_in_admin_and_invoices(): void
    {
        $order = $this->createOrder(['payment_status' => 'paid', 'paid_at' => now(), 'moneybag_txn_id' => 'txn_1', 'moneybag_channel' => 'bKash']);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get(route('admin.payments.index', ['method' => 'moneybag', 'search' => 'txn_1']))
            ->assertOk()->assertSee($order->order_number)->assertSee('Moneybag Online (bKash)');
        $this->actingAs($admin)->get(route('admin.orders.show', $order))->assertOk()->assertSee('Moneybag Online')->assertSee('txn_1');
        $this->actingAs($admin)->get(route('admin.payments.invoice', $order))->assertOk()->assertSee('Moneybag Online')->assertSee('txn_1');
        $this->assertStringContainsString('Moneybag Online (bKash)', (new OrderInvoiceMail($order))->render());
    }
}
