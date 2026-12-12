<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Cart;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\ShippingSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CheckoutOrderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->configureShipping();
        config([
            'services.midtrans.server_key' => 'sandbox-server-test',
            'services.midtrans.client_key' => 'sandbox-client-test',
            'services.midtrans.signature_key' => 'sandbox-signature-test',
            'services.midtrans.is_production' => false,
            'services.midtrans.snap_url' => 'https://app.sandbox.midtrans.com/snap/v1/transactions',
        ]);
    }

    public function test_logged_in_checkout_uses_saved_address_server_rates_and_snapshots(): void
    {
        $this->fakeProviders();
        $user = User::factory()->create();
        $address = $this->address($user);
        $product = $this->product(['name' => 'Arabica Saat Order', 'price' => '10000.00', 'stock' => 5]);
        $cart = $this->cart($user, $product, 2);

        $this->actingAs($user)->get(route('checkout.index'))
            ->assertOk()->assertSee('Layanan pengiriman')->assertSee('Biteship Testing API');
        $rates = $this->actingAs($user)->postJson(route('checkout.shipping-rates'), ['address_id' => $address->id])->assertOk()->json('rates');
        $shippingCode = $rates[0]['code'];

        $response = $this->post(route('checkout.store'), [
            'address_id' => $address->id,
            'shipping_service' => $shippingCode,
            'shipping_cost' => '0',
            'total' => '1',
        ]);

        $order = Order::where('user_id', $user->id)->firstOrFail();
        $response->assertRedirect(route('orders.show', $order->order_number));
        $this->assertSame('pending', $order->status);
        $this->assertSame('pending', $order->payment_status);
        $this->assertSame('20000.00', $order->subtotal);
        $this->assertSame('15000.00', $order->shipping_cost);
        $this->assertSame('35000.00', $order->total);
        $this->assertSame('JNE', $order->shipping_courier_name);
        $this->assertSame('Jl. Gudang 1, Medan Baru, Medan, Sumatera Utara, 20154', $order->shipping_origin);
        $this->assertSame('Arabica Saat Order', $order->items()->firstOrFail()->product_name);
        $this->assertSame('10000.00', $order->items()->firstOrFail()->unit_price);
        $this->assertSame(2, $order->items()->firstOrFail()->quantity);
        $this->assertNotNull($order->midtrans_snap_token);
        $this->assertDatabaseCount('cart_items', 0);
        $this->assertSame(5, $product->fresh()->stock);
        $this->assertNotNull($cart->id);

        Http::assertSent(fn (ClientRequest $request) => str_contains($request->url(), '/snap/v1/transactions')
            && $request['transaction_details']['order_id'] === $order->order_number
            && $request['transaction_details']['gross_amount'] === 35000
            && $request['enabled_payments'] === ['bank_transfer', 'gopay', 'shopeepay']);

        $this->actingAs($user)->get(route('orders.show', $order->order_number))
            ->assertOk()->assertSee('sandbox-client-test')->assertDontSee('sandbox-server-test')->assertDontSee('sandbox-signature-test');

        $product->update(['name' => 'Nama Produk Diubah', 'price' => '20000.00']);
        $this->actingAs($user)->get(route('orders.show', $order->order_number))
            ->assertOk()->assertSee('Arabica Saat Order')->assertDontSee('Nama Produk Diubah')->assertSee('Rp10.000');
        $this->assertSame('35000.00', $order->fresh()->total);
    }

    public function test_automated_checkout_tests_use_sqlite_in_memory(): void
    {
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
    }

    public function test_guest_checkout_starts_payment_and_keeps_secure_guest_token(): void
    {
        $this->fakeProviders();
        $product = $this->product(['name' => 'Kopi Tamu', 'price' => '20000.00', 'stock' => 4]);
        $this->withSession(['cart.items' => [$product->id => 2]])->get(route('checkout.index'))->assertOk()->assertSee('Checkout sebagai tamu');
        $this->postJson(route('checkout.shipping-rates'), ['postal_code' => '20154'])->assertOk();
        $shippingCode = $this->postJson(route('checkout.shipping-rates'), ['postal_code' => '20154'])->json('rates.0.code');

        $response = $this->post(route('checkout.store'), $this->guestCheckoutInput(['shipping_service' => $shippingCode]));
        $order = Order::whereNull('user_id')->firstOrFail();
        $response->assertRedirect();
        $this->assertSame('pending', $order->payment_status);
        $this->assertNotNull($order->midtrans_snap_token);
        $this->assertNotNull($order->guest_access_token_hash);
        $this->assertNotSame($order->order_number, $order->guest_access_token_hash);
        $this->assertSame(4, $product->fresh()->stock);
        $this->assertNull(session('cart.items'));
        $location = $response->headers->get('Location');
        $this->assertMatchesRegularExpression('#/pesanan/tamu/[a-f0-9]{64}$#', $location);
        $token = basename($location);
        $this->assertSame(hash('sha256', $token), $order->guest_access_token_hash);
        $this->get($location)->assertOk()->assertSee($order->order_number)->assertSee('Biteship Testing API');
    }

    public function test_invalid_address_quote_or_stock_does_not_create_order_or_empty_cart(): void
    {
        $this->fakeProviders();
        $product = $this->product(['stock' => 3]);
        $this->withSession(['cart.items' => [$product->id => 2]])
            ->from(route('checkout.index'))
            ->post(route('checkout.store'), $this->guestCheckoutInput(['phone' => 'abc', 'shipping_service' => 'bs_'.str_repeat('a', 32)]))
            ->assertRedirect(route('checkout.index'))->assertSessionHasErrors('phone');
        $this->assertSame(2, session('cart.items')[$product->id]);
        $this->assertDatabaseCount('orders', 0);

        $this->postJson(route('checkout.shipping-rates'), ['postal_code' => '123'])->assertUnprocessable();
        $this->postJson(route('checkout.shipping-rates'), ['postal_code' => '20154'])->assertOk();
        $shippingCode = $this->postJson(route('checkout.shipping-rates'), ['postal_code' => '20154'])->json('rates.0.code');
        $product->update(['stock' => 1]);
        $this->from(route('checkout.index'))->post(route('checkout.store'), $this->guestCheckoutInput(['shipping_service' => $shippingCode]))
            ->assertRedirect(route('checkout.index'))->assertSessionHasErrors('cart');
        $this->assertSame(2, session('cart.items')[$product->id]);
        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(1, $product->fresh()->stock);
    }

    public function test_checkout_rejects_stale_shipping_price_and_midtrans_failure_is_safe(): void
    {
        $product = $this->product();
        $rateCalls = 0;
        Http::fake(function (ClientRequest $request) use (&$rateCalls) {
            if (str_contains($request->url(), '/v1/couriers')) {
                return Http::response(['couriers' => [['courier_code' => 'jne']]], 200);
            }
            if (str_contains($request->url(), '/v1/rates/couriers')) {
                $rateCalls++;

                return Http::response(['pricing' => $rateCalls === 1 ? [$this->shippingRate()] : []], 200);
            }

            return Http::response([], 404);
        });
        $this->withSession(['cart.items' => [$product->id => 1]])->postJson(route('checkout.shipping-rates'), ['postal_code' => '20154'])->assertOk();
        $code = 'bs_'.substr(hash('sha256', 'jne|reg'), 0, 32);
        $this->from(route('checkout.index'))->post(route('checkout.store'), $this->guestCheckoutInput(['shipping_service' => $code]))
            ->assertRedirect(route('checkout.index'))->assertSessionHasErrors('shipping_service');
        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(1, session('cart.items')[$product->id]);
    }

    public function test_midtrans_failure_is_safe_and_keeps_order_available_for_retry(): void
    {
        $product = $this->product();
        Http::fake(function (ClientRequest $request) {
            if (str_contains($request->url(), '/v1/couriers')) {
                return Http::response(['couriers' => [['courier_code' => 'jne']]], 200);
            }
            if (str_contains($request->url(), '/v1/rates/couriers')) {
                return Http::response(['pricing' => [$this->shippingRate()]], 200);
            }
            if (str_contains($request->url(), '/snap/v1/transactions')) {
                return Http::response(['error_messages' => ['secret response must not leak']], 401);
            }

            return Http::response([], 404);
        });
        $this->withSession(['cart.items' => [$product->id => 1]])
            ->postJson(route('checkout.shipping-rates'), ['postal_code' => '20154'])->assertOk();
        $code = 'bs_'.substr(hash('sha256', 'jne|reg'), 0, 32);
        $this->postJson(route('checkout.shipping-rates'), ['postal_code' => '20154'])->assertOk();
        $this->from(route('checkout.index'))->post(route('checkout.store'), $this->guestCheckoutInput(['shipping_service' => $code]))
            ->assertRedirect()->assertSessionHas('payment_error', 'Pesanan tersimpan, tetapi pembayaran belum dapat dimulai. Silakan coba lagi dari halaman pesanan.');
        $this->assertDatabaseCount('orders', 1);
        $this->assertNull(Order::query()->firstOrFail()->midtrans_snap_token);
        $this->assertSame(10, $product->fresh()->stock);
        $this->assertStringNotContainsString('secret response', session('payment_error'));
    }

    public function test_biteship_unreachable_destination_and_api_timeout_return_clear_errors(): void
    {
        $product = $this->product();
        Http::fake(function (ClientRequest $request) {
            if (str_contains($request->url(), '/v1/couriers')) {
                return Http::response(['couriers' => [['courier_code' => 'jne']]], 200);
            }
            if (str_contains($request->url(), '/v1/rates/couriers')) {
                return Http::response(['code' => 40001010], 400);
            }

            return Http::response([], 404);
        });

        $this->withSession(['cart.items' => [$product->id => 1]])
            ->postJson(route('checkout.shipping-rates'), ['postal_code' => '99999'])
            ->assertUnprocessable()->assertJsonPath('message', 'Tidak ada layanan kurir untuk lokasi tujuan ini.');

        Http::fake(fn () => throw new ConnectionException('private networking details'));
        $this->postJson(route('checkout.shipping-rates'), ['postal_code' => '20154'])
            ->assertUnprocessable()->assertJsonPath('message', 'Biteship tidak merespons. Periksa koneksi lalu coba hitung ulang ongkir.');
    }

    public function test_biteship_rates_include_multiple_services_and_database_weight(): void
    {
        $product = $this->product(['weight_grams' => 350, 'price' => '18000.00']);
        Http::fake(function (ClientRequest $request) {
            if (str_contains($request->url(), '/v1/couriers')) {
                return Http::response(['couriers' => [['courier_code' => 'jne'], ['courier_code' => 'sicepat']]], 200);
            }
            if (str_contains($request->url(), '/v1/rates/couriers')) {
                return Http::response(['pricing' => [
                    $this->shippingRate(15000),
                    array_merge($this->shippingRate(22000), [
                        'company' => 'sicepat', 'courier_name' => 'SiCepat', 'courier_code' => 'sicepat',
                        'courier_service_name' => 'BEST', 'courier_service_code' => 'best',
                    ]),
                ]], 200);
            }

            return Http::response([], 404);
        });

        $this->withSession(['cart.items' => [$product->id => 2]])
            ->postJson(route('checkout.shipping-rates'), ['postal_code' => '20154'])
            ->assertOk()->assertJsonCount(2, 'rates')->assertJsonPath('rates.0.cost_cents', 1500000);

        Http::assertSent(fn (ClientRequest $request) => str_contains($request->url(), '/v1/rates/couriers')
            && $request['destination_postal_code'] === 20154
            && $request['items'][0]['weight'] === 350
            && $request['items'][0]['quantity'] === 2
            && $request['items'][0]['value'] === 18000);
    }

    public function test_customer_order_access_remains_isolated_and_guest_token_is_required(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $order = $this->order(['user_id' => $other->id]);
        $this->actingAs($owner)->get(route('orders.show', $order->order_number))->assertNotFound();
        $this->get(route('orders.guest.show', str_repeat('b', 64)))->assertNotFound();

        $guestOrder = $this->order(['user_id' => null, 'guest_access_token_hash' => hash('sha256', str_repeat('a', 64))]);
        $this->get(route('orders.guest.show', str_repeat('a', 64)))->assertOk()->assertSee($guestOrder->order_number);
        $this->get(route('orders.guest.show', str_repeat('c', 64)))->assertNotFound();
    }

    public function test_valid_settlement_reduces_stock_once_and_duplicate_webhook_is_idempotent(): void
    {
        $product = $this->product(['stock' => 5]);
        $order = $this->order(['total' => '39000.00']);
        $order->items()->create(['product_id' => $product->id, 'product_name' => 'Snapshot', 'unit_price' => '12000.00', 'quantity' => 2, 'subtotal' => '24000.00']);
        $payload = $this->notification($order, 'settlement');

        $this->postJson(route('webhooks.midtrans'), $payload)->assertOk();
        $this->postJson(route('webhooks.midtrans'), $payload)->assertOk();
        $this->assertSame(3, $product->fresh()->stock);
        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->assertSame('processing', $order->fresh()->status);
        $this->assertSame('processed', $order->fresh()->stock_processing_status);
        $this->assertDatabaseCount('payment_events', 1);
    }

    public function test_approved_capture_notification_is_also_confirmed_once(): void
    {
        $product = $this->product(['stock' => 3]);
        $order = $this->order(['total' => '25000.00']);
        $order->items()->create(['product_id' => $product->id, 'product_name' => 'Snapshot', 'unit_price' => '10000.00', 'quantity' => 1, 'subtotal' => '10000.00']);
        $payload = $this->notification($order, 'capture', '25000.00');
        $payload['status_code'] = '200';
        $payload['signature_key'] = hash('sha512', $payload['order_id'].$payload['status_code'].$payload['gross_amount'].'sandbox-signature-test');

        $this->postJson(route('webhooks.midtrans'), $payload)->assertOk();
        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->assertSame(2, $product->fresh()->stock);
    }

    public function test_pending_payment_does_not_reduce_stock_and_bad_signature_or_amount_is_rejected(): void
    {
        $product = $this->product(['stock' => 5]);
        $order = $this->order(['total' => '25000.00']);
        $order->items()->create(['product_id' => $product->id, 'product_name' => 'Snapshot', 'unit_price' => '10000.00', 'quantity' => 1, 'subtotal' => '10000.00']);
        $invalid = $this->notification($order, 'settlement');
        $invalid['signature_key'] = str_repeat('f', 128);
        $this->postJson(route('webhooks.midtrans'), $invalid)->assertUnauthorized();

        $wrongAmount = $this->notification($order, 'settlement', '25001.00');
        $this->postJson(route('webhooks.midtrans'), $wrongAmount)->assertUnprocessable();

        $this->postJson(route('webhooks.midtrans'), $this->notification($order, 'pending', '25000.00'))->assertOk();
        $this->assertSame(5, $product->fresh()->stock);
        $this->assertSame('pending', $order->fresh()->payment_status);
        $this->assertSame(1, $order->paymentEvents()->count());
    }

    public function test_paid_order_with_insufficient_stock_is_marked_for_manual_review_without_negative_stock(): void
    {
        $product = $this->product(['stock' => 1]);
        $order = $this->order(['total' => '25000.00']);
        $order->items()->create(['product_id' => $product->id, 'product_name' => 'Snapshot', 'unit_price' => '10000.00', 'quantity' => 2, 'subtotal' => '20000.00']);

        $this->postJson(route('webhooks.midtrans'), $this->notification($order, 'settlement', '25000.00'))->assertOk();
        $order->refresh();
        $this->assertSame('paid', $order->payment_status);
        $this->assertSame('manual_review', $order->status);
        $this->assertSame('manual_review', $order->stock_processing_status);
        $this->assertNotEmpty($order->stock_processing_error);
        $this->assertSame(1, $product->fresh()->stock);
    }

    public function test_expire_cancel_deny_and_refund_statuses_are_recorded_without_stock_changes(): void
    {
        $eventCount = 0;
        foreach ([
            'expire' => 'expired',
            'cancel' => 'failed',
            'deny' => 'failed',
            'refund' => 'refunded',
        ] as $transactionStatus => $expectedPaymentStatus) {
            $product = $this->product();
            $order = $this->order(['total' => '25000.00']);
            $order->items()->create(['product_id' => $product->id, 'product_name' => 'Snapshot', 'unit_price' => '10000.00', 'quantity' => 1, 'subtotal' => '10000.00']);

            $this->postJson(route('webhooks.midtrans'), $this->notification($order, $transactionStatus, '25000.00'))->assertOk();
            $eventCount++;
            $this->assertSame($expectedPaymentStatus, $order->fresh()->payment_status);
            $this->assertSame(10, $product->fresh()->stock);
            $this->assertDatabaseCount('payment_events', $eventCount);
        }
    }

    public function test_admin_can_see_payment_and_stock_audit_but_cannot_change_payment_status(): void
    {
        $customer = User::factory()->create();
        $order = $this->order(['user_id' => $customer->id]);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get(route('admin.orders.show', $order->order_number))
            ->assertOk()->assertSee('Midtrans transaction ID')->assertSee('Pemrosesan stok')->assertDontSee('Ubah status pembayaran');
        $this->assertSame('pending', $order->fresh()->payment_status);
    }

    public function test_only_admin_can_set_medan_shipping_origin_address(): void
    {
        $customer = User::factory()->create();
        $this->actingAs($customer)->get(route('admin.shipping-settings.edit'))->assertForbidden();

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get(route('admin.shipping-settings.edit'))->assertOk()->assertSee('Alamat asal pengiriman');
        $this->put(route('admin.shipping-settings.update'), [
            'origin_name' => 'Gudang Monokotil',
            'origin_phone' => '+62 812 3456 7890',
            'origin_address' => 'Jl. Gudang Baru No. 8',
            'origin_district' => 'Medan Baru',
            'origin_postal_code' => '20154',
        ])->assertRedirect();

        $this->assertDatabaseHas('shipping_settings', [
            'origin_address' => 'Jl. Gudang Baru No. 8',
            'origin_city' => 'Medan',
            'origin_province' => 'Sumatera Utara',
        ]);
    }

    private function configureShipping(): void
    {
        ShippingSetting::query()->updateOrCreate(['id' => 1], [
            'origin_name' => 'Monokotil', 'origin_phone' => '0611234567',
            'origin_address' => 'Jl. Gudang 1', 'origin_district' => 'Medan Baru',
            'origin_city' => 'Medan', 'origin_province' => 'Sumatera Utara',
            'origin_postal_code' => '20154',
        ]);
    }

    private function fakeProviders(): void
    {
        Http::fake(function (ClientRequest $request) {
            if (str_contains($request->url(), '/v1/couriers')) {
                return Http::response(['couriers' => [['courier_code' => 'jne'], ['courier_code' => 'jne']]], 200);
            }
            if (str_contains($request->url(), '/v1/rates/couriers')) {
                return Http::response(['success' => true, 'pricing' => [$this->shippingRate()]], 200);
            }
            if (str_contains($request->url(), '/snap/v1/transactions')) {
                return Http::response(['token' => 'sandbox-snap-token'], 201);
            }

            return Http::response([], 404);
        });
    }

    private function shippingRate(int $price = 15000): array
    {
        return [
            'company' => 'jne', 'courier_name' => 'JNE', 'courier_code' => 'jne',
            'courier_service_name' => 'REG', 'courier_service_code' => 'reg',
            'description' => 'Layanan reguler', 'shipment_duration_range' => '2 - 4',
            'shipment_duration_unit' => 'days', 'price' => $price,
        ];
    }

    private function guestCheckoutInput(array $overrides = []): array
    {
        return array_merge([
            'recipient_name' => 'Penerima Tamu', 'phone' => '+62 812 3456 7890',
            'province' => 'Sumatera Utara', 'city' => 'Medan', 'district' => 'Medan Baru',
            'postal_code' => '20154', 'full_address' => 'Jl. Tamu Nomor 1',
            'address_note' => 'Pagar hitam', 'shipping_service' => 'bs_'.substr(hash('sha256', 'jne|reg'), 0, 32),
        ], $overrides);
    }

    private function notification(Order $order, string $status, string $amount = '39000.00'): array
    {
        $payload = [
            'order_id' => $order->order_number,
            'status_code' => $status === 'settlement' ? '200' : '201',
            'gross_amount' => $amount,
            'transaction_status' => $status,
            'transaction_id' => 'midtrans-transaction-'.$status,
            'payment_type' => 'bank_transfer',
            'fraud_status' => 'accept',
            'signature_key' => '',
        ];
        $payload['signature_key'] = hash('sha512', $payload['order_id'].$payload['status_code'].$payload['gross_amount'].'sandbox-signature-test');

        return $payload;
    }

    private function order(array $overrides = []): Order
    {
        return Order::create(array_merge([
            'order_number' => 'MKT-TEST-'.strtoupper(bin2hex(random_bytes(4))),
            'recipient_name' => 'Penerima Uji', 'phone' => '+62 81234567890',
            'full_address' => 'Jl. Uji Nomor 1', 'district' => 'Medan Baru',
            'city' => 'Medan', 'province' => 'Sumatera Utara', 'postal_code' => '20154',
            'shipping_origin' => 'Medan, Sumatera Utara', 'shipping_service' => 'JNE · REG',
            'subtotal' => '10000.00', 'shipping_cost' => '15000.00', 'total' => '25000.00',
            'status' => 'pending', 'payment_status' => 'pending', 'stock_processing_status' => 'pending',
        ], $overrides));
    }

    private function address(User $user): Address
    {
        return $user->addresses()->create([
            'recipient_name' => 'Penerima Simpanan', 'phone' => '+62 812 3456 7890',
            'province' => 'Sumatera Utara', 'city' => 'Medan', 'district' => 'Medan Baru',
            'postal_code' => '20154', 'full_address' => 'Jl. Simpanan Nomor 1', 'is_primary' => true,
        ]);
    }

    private function cart(User $user, Product $product, int $quantity): Cart
    {
        $cart = $user->cart()->create();
        $cart->items()->create(['product_id' => $product->id, 'quantity' => $quantity]);

        return $cart;
    }

    private function product(array $overrides = []): Product
    {
        $categoryName = 'Kopi Uji '.($overrides['sku'] ?? strtoupper(bin2hex(random_bytes(3))));
        $category = Category::create(['name' => $categoryName, 'slug' => strtolower(str_replace(' ', '-', $categoryName))]);

        return Product::create(array_merge([
            'category_id' => $category->id, 'name' => 'Simpan Snapshot',
            'slug' => 'simpan-snapshot-'.strtolower(bin2hex(random_bytes(3))),
            'sku' => 'SNAPSHOT-'.strtoupper(bin2hex(random_bytes(3))),
            'price' => '12000.00', 'description' => 'Produk untuk pengujian checkout.',
            'product_type' => 'Biji kopi', 'weight_grams' => 200, 'stock' => 10, 'is_active' => true,
        ], $overrides));
    }
}
