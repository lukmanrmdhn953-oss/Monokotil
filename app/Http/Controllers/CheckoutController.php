<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\Order;
use App\Models\Product;
use App\Models\ShippingSetting;
use App\Models\User;
use App\Services\Payments\MidtransSnapService;
use App\Services\Shipping\ShippingQuoteProvider;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;

class CheckoutController extends Controller
{
    private const MAX_ORDER_CENTS = 999_999_999_999_999_999;

    public function __construct(
        private readonly ShippingQuoteProvider $shipping,
        private readonly MidtransSnapService $midtrans,
    ) {}

    public function index(Request $request): View|RedirectResponse
    {
        $items = $this->currentCartItems($request);
        if ($items === []) {
            return redirect()->route('cart.index')->with('status', 'Tambahkan produk sebelum melanjutkan ke checkout.');
        }

        $addresses = $request->user()?->addresses()->orderByDesc('is_primary')->orderBy('id')->get() ?? collect();
        $primaryAddressId = $addresses->firstWhere('is_primary', true)?->id ?? $addresses->first()?->id;

        return view('customer.checkout.index', [
            'items' => $items,
            'subtotalCents' => array_sum(array_column($items, 'subtotal_cents')),
            'addresses' => $addresses,
            'primaryAddressId' => $primaryAddressId,
            'cartAvailable' => collect($items)->every(fn (array $item) => $item['available']),
        ]);
    }

    public function shippingRates(Request $request): JsonResponse
    {
        $user = $request->user();
        $hasSavedAddresses = $user?->addresses()->exists() ?? false;
        if ($hasSavedAddresses) {
            $validated = $request->validate([
                'address_id' => ['required', 'integer', Rule::exists('addresses', 'id')->where(fn ($query) => $query->where('user_id', $user->id))],
            ]);
            $postalCode = $user->addresses()->whereKey($validated['address_id'])->value('postal_code');
        } else {
            $validated = $request->validate(['postal_code' => ['required', 'string', 'regex:/^[0-9]{5}$/']]);
            $postalCode = $validated['postal_code'];
        }

        $items = $this->currentCartItems($request);
        if ($items === [] || collect($items)->contains(fn (array $item) => ! $item['available'])) {
            return response()->json(['message' => 'Periksa kembali cart dan ketersediaan stok sebelum menghitung ongkir.'], 422);
        }

        try {
            $origin = ShippingSetting::current();
            $rates = $this->shipping->quote($this->quoteItems($items), $postalCode, $origin);
        } catch (RuntimeException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        $this->storeShippingQuote($request, $items, $postalCode, $rates, $origin);

        return response()->json([
            'rates' => collect($rates)->map(fn (array $rate, string $code) => [
                'code' => $code,
                'courier_name' => $rate['courier_name'],
                'service_name' => $rate['service_name'],
                'description' => $rate['description'],
                'duration' => $rate['duration'],
                'cost_cents' => $rate['cost_cents'],
            ])->values(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $hasSavedAddresses = $user?->addresses()->exists() ?? false;
        $rules = ['shipping_service' => ['required', 'string', 'regex:/^bs_[a-f0-9]{32}$/']];
        if ($hasSavedAddresses) {
            $rules['address_id'] = ['required', 'integer', Rule::exists('addresses', 'id')->where(fn ($query) => $query->where('user_id', $user->id))];
        } else {
            $rules += [
                'recipient_name' => ['required', 'string', 'max:255'],
                'phone' => ['required', 'string', 'max:30', 'regex:/^\\+?[0-9\\s().-]{8,30}$/'],
                'province' => ['required', 'string', 'max:255'],
                'city' => ['required', 'string', 'max:255'],
                'district' => ['required', 'string', 'max:255'],
                'postal_code' => ['required', 'string', 'regex:/^[0-9]{5}$/'],
                'full_address' => ['required', 'string', 'max:3000'],
                'address_note' => ['nullable', 'string', 'max:1000'],
            ];
        }
        $validated = $request->validate($rules);
        $addressId = $hasSavedAddresses ? (int) $validated['address_id'] : null;
        $manualAddress = $hasSavedAddresses ? null : $validated;
        $quoteSession = $request->session()->get('biteship.shipping_quote');
        $guestToken = $user ? null : bin2hex(random_bytes(32));

        $order = DB::transaction(function () use ($request, $user, $addressId, $manualAddress, $validated, $quoteSession, $guestToken): Order {
            $lockedUser = null;
            if ($user) {
                $lockedUser = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
                if ($addressId !== null) {
                    $savedAddress = $lockedUser->addresses()->whereKey($addressId)->lockForUpdate()->firstOrFail();
                    $address = $savedAddress->only([
                        'recipient_name', 'phone', 'province', 'city', 'district', 'postal_code', 'full_address',
                    ]);
                    $address['address_note'] = $savedAddress->note;
                } else {
                    $address = $manualAddress;
                }

                $cart = Cart::query()->where('user_id', $lockedUser->id)->lockForUpdate()->first();
                $cartItems = $cart?->items()->lockForUpdate()->get() ?? collect();
                $quantities = $cartItems->pluck('quantity', 'product_id')->all();
            } else {
                $address = $manualAddress;
                $quantities = $request->session()->get('cart.items', []);
                if (! is_array($quantities)) {
                    $quantities = [];
                }
            }

            if ($quantities === []) {
                throw ValidationException::withMessages(['cart' => 'Keranjang kosong. Periksa kembali sebelum membuat pesanan.']);
            }
            foreach ($quantities as $productId => $quantity) {
                if (! ctype_digit((string) $productId) || ! is_numeric($quantity) || (int) $quantity < 1) {
                    throw ValidationException::withMessages(['cart' => 'Isi keranjang tidak valid. Muat ulang keranjang dan coba lagi.']);
                }
                $quantities[$productId] = (int) $quantity;
            }

            $products = Product::query()->whereIn('id', array_keys($quantities))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            if ($products->count() !== count($quantities)) {
                throw ValidationException::withMessages(['cart' => 'Ada produk yang sudah tidak tersedia. Muat ulang keranjang.']);
            }

            $lines = [];
            $subtotalCents = 0;
            foreach ($quantities as $productId => $quantity) {
                $product = $products->get((int) $productId);
                if (! $product->is_active) {
                    throw ValidationException::withMessages(['cart' => "{$product->name} sudah tidak aktif."]);
                }
                if ($quantity > $product->stock) {
                    throw ValidationException::withMessages(['cart' => "Stok {$product->name} berubah. Tersedia {$product->stock} unit."]);
                }

                $unitPriceCents = $this->priceToCents((string) $product->getRawOriginal('price'));
                if ($unitPriceCents > intdiv(self::MAX_ORDER_CENTS, $quantity)) {
                    throw ValidationException::withMessages(['cart' => 'Nilai pesanan melampaui batas transaksi yang didukung.']);
                }
                $lineCents = $unitPriceCents * $quantity;
                if ($subtotalCents > self::MAX_ORDER_CENTS - $lineCents) {
                    throw ValidationException::withMessages(['cart' => 'Nilai pesanan melampaui batas transaksi yang didukung.']);
                }
                $subtotalCents += $lineCents;
                $lines[] = ['product' => $product, 'quantity' => $quantity, 'unit_price_cents' => $unitPriceCents, 'subtotal_cents' => $lineCents];
            }

            $cartSnapshot = array_map(fn (array $line) => [
                'product_id' => $line['product']->id,
                'name' => $line['product']->name,
                'quantity' => $line['quantity'],
                'unit_price_cents' => $line['unit_price_cents'],
                'weight_grams' => $line['product']->weight_grams,
            ], $lines);
            $origin = ShippingSetting::current();
            $this->assertShippingQuoteIsCurrent($quoteSession, $cartSnapshot, $address['postal_code'], $origin);
            try {
                $shippingOptions = $this->shipping->quote($this->quoteItems($lines), $address['postal_code'], $origin);
            } catch (RuntimeException $exception) {
                throw ValidationException::withMessages(['shipping_service' => $exception->getMessage()]);
            }

            $shippingCode = $validated['shipping_service'];
            if (! isset($shippingOptions[$shippingCode])) {
                throw ValidationException::withMessages(['shipping_service' => 'Layanan pengiriman sudah berubah. Hitung ulang tarif lalu pilih layanan kembali.']);
            }
            if (($quoteSession['rates'][$shippingCode]['cost_cents'] ?? null) !== $shippingOptions[$shippingCode]['cost_cents']) {
                throw ValidationException::withMessages(['shipping_service' => 'Tarif berubah sejak terakhir dihitung. Hitung ulang ongkir sebelum membuat pesanan.']);
            }

            $shipping = $shippingOptions[$shippingCode];
            if ($subtotalCents > self::MAX_ORDER_CENTS - $shipping['cost_cents']) {
                throw ValidationException::withMessages(['cart' => 'Nilai pesanan melampaui batas transaksi yang didukung.']);
            }

            $order = Order::create([
                'order_number' => $this->newOrderNumber(),
                'user_id' => $lockedUser?->id,
                'guest_access_token_hash' => $guestToken ? hash('sha256', $guestToken) : null,
                'recipient_name' => $address['recipient_name'],
                'phone' => $address['phone'],
                'full_address' => $address['full_address'],
                'district' => $address['district'],
                'city' => $address['city'],
                'province' => $address['province'],
                'postal_code' => $address['postal_code'],
                'address_note' => $address['address_note'] ?? null,
                'shipping_origin' => implode(', ', array_filter([
                    $origin->origin_address, $origin->origin_district, $origin->origin_city,
                    $origin->origin_province, $origin->origin_postal_code,
                ])),
                'shipping_courier_code' => $shipping['courier_code'],
                'shipping_courier_name' => $shipping['courier_name'],
                'shipping_service_code' => $shipping['service_code'],
                'shipping_service' => $shipping['courier_name'].' · '.$shipping['service_name'],
                'shipping_duration' => $shipping['duration'],
                'shipping_quote_id' => $shippingCode,
                'subtotal' => $this->centsToDecimal($subtotalCents),
                'shipping_cost' => $this->centsToDecimal($shipping['cost_cents']),
                'total' => $this->centsToDecimal($subtotalCents + $shipping['cost_cents']),
                'status' => 'pending',
                'payment_status' => 'pending',
                'stock_processing_status' => 'pending',
            ]);

            foreach ($lines as $line) {
                $order->items()->create([
                    'product_id' => $line['product']->id,
                    'product_name' => $line['product']->name,
                    'unit_price' => $this->centsToDecimal($line['unit_price_cents']),
                    'quantity' => $line['quantity'],
                    'subtotal' => $this->centsToDecimal($line['subtotal_cents']),
                ]);
            }

            if ($lockedUser && isset($cart)) {
                $cart->items()->delete();
            }

            return $order;
        });

        $request->session()->forget('biteship.shipping_quote');
        $returnRoute = $guestToken
            ? route('orders.guest.show', $guestToken)
            : route('orders.show', $order);
        if ($guestToken) {
            $request->session()->forget('cart.items');
        }

        return $this->redirectWithPayment($order, $returnRoute);
    }

    private function currentCartItems(Request $request): array
    {
        if ($request->user()) {
            $cart = $request->user()->cart()->with('items.product.category')->first();
            $cartItems = $cart?->items ?? collect();
            $quantities = $cartItems->filter(fn ($item) => $item->product)->pluck('quantity', 'product_id')->all();
            $products = $cartItems->filter(fn ($item) => $item->product)->pluck('product')->keyBy('id');
        } else {
            $quantities = $request->session()->get('cart.items', []);
            if (! is_array($quantities)) {
                return [];
            }
            $products = Product::with('category')->whereIn('id', array_keys($quantities))->get()->keyBy('id');
        }

        $items = [];
        foreach ($quantities as $productId => $quantity) {
            $product = $products->get((int) $productId);
            if (! $product || ! is_numeric($quantity) || (int) $quantity < 1) {
                continue;
            }
            $quantity = (int) $quantity;
            $unitPriceCents = $this->priceToCents((string) $product->getRawOriginal('price'));
            $items[] = [
                'product' => $product,
                'quantity' => $quantity,
                'unit_price_cents' => $unitPriceCents,
                'subtotal_cents' => $unitPriceCents * $quantity,
                'available' => $product->is_active && $product->stock >= $quantity && $product->stock > 0,
            ];
        }

        return $items;
    }

    private function quoteItems(array $items): array
    {
        return array_map(fn (array $item) => ['product' => $item['product'], 'quantity' => $item['quantity']], $items);
    }

    private function storeShippingQuote(Request $request, array $items, string $postalCode, array $rates, ShippingSetting $origin): void
    {
        $snapshot = array_map(fn (array $item) => [
            'product_id' => $item['product']->id,
            'name' => $item['product']->name,
            'quantity' => $item['quantity'],
            'unit_price_cents' => $item['unit_price_cents'],
            'weight_grams' => $item['product']->weight_grams,
        ], $items);
        $request->session()->put('biteship.shipping_quote', [
            'postal_code' => $postalCode,
            'cart_signature' => hash('sha256', json_encode($snapshot)),
            'origin_signature' => $this->originSignature($origin),
            'rates' => collect($rates)->map(fn (array $rate) => ['cost_cents' => $rate['cost_cents']])->all(),
            'quoted_at' => now()->timestamp,
        ]);
    }

    private function assertShippingQuoteIsCurrent(?array $quote, array $snapshot, string $postalCode, ShippingSetting $origin): void
    {
        if (! $quote
            || ($quote['postal_code'] ?? null) !== $postalCode
            || ($quote['cart_signature'] ?? null) !== hash('sha256', json_encode($snapshot))
            || ($quote['origin_signature'] ?? null) !== $this->originSignature($origin)
            || now()->timestamp - (int) ($quote['quoted_at'] ?? 0) > 600) {
            throw ValidationException::withMessages(['shipping_service' => 'Hitung ulang tarif Biteship sebelum membuat pesanan.']);
        }
    }

    private function originSignature(ShippingSetting $origin): string
    {
        return hash('sha256', json_encode([
            $origin->origin_address,
            $origin->origin_district,
            $origin->origin_postal_code,
        ]));
    }

    private function redirectWithPayment(Order $order, string $returnRoute): RedirectResponse
    {
        try {
            $order->load(['items', 'user']);
            $token = $this->midtrans->createToken($order);
            $order->forceFill(['midtrans_snap_token' => $token])->save();

            return redirect($returnRoute)->with('snap_token', $token)->with('snap_order_number', $order->order_number);
        } catch (RuntimeException) {
            return redirect($returnRoute)->with('payment_error', 'Pesanan tersimpan, tetapi pembayaran belum dapat dimulai. Silakan coba lagi dari halaman pesanan.');
        }
    }

    private function priceToCents(string $price): int
    {
        [$whole, $fraction] = array_pad(explode('.', $price, 2), 2, '');
        $fraction = (int) str_pad(substr($fraction, 0, 2), 2, '0');

        return ((int) $whole * 100) + $fraction;
    }

    private function centsToDecimal(int $cents): string
    {
        return intdiv($cents, 100).'.'.str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }

    private function newOrderNumber(): string
    {
        do {
            $orderNumber = 'MKT-'.now()->format('Ymd').'-'.Str::upper(Str::random(12));
        } while (Order::query()->where('order_number', $orderNumber)->exists());

        return $orderNumber;
    }
}
