<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CartController extends Controller
{
    public function index(Request $request): View
    {
        $items = $request->user()
            ? $this->databaseItems($request->user()->cart()->with('items.product.category')->first())
            : $this->sessionItems($request);

        $totalCents = array_sum(array_column($items, 'subtotal_cents'));
        $canCheckout = collect($items)->every(fn (array $item) => $item['available']);

        return view('customer.cart.index', compact('items', 'totalCents', 'canCheckout'));
    }

    public function store(Request $request, Product $product): RedirectResponse
    {
        $input = $request->validate(['quantity' => ['required', 'integer', 'min:1', 'max:100000000']]);
        $quantity = (int) $input['quantity'];

        if ($request->user()) {
            DB::transaction(function () use ($request, $product, $quantity): void {
                $user = User::query()->whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
                $freshProduct = Product::query()->whereKey($product->id)->lockForUpdate()->first();
                $this->ensureAvailable($freshProduct);

                $cart = $user->cart()->firstOrCreate([]);
                $item = $cart->items()->where('product_id', $freshProduct->id)->first();
                $newQuantity = ($item?->quantity ?? 0) + $quantity;
                $this->ensureStock($freshProduct, $newQuantity);

                if ($item) {
                    $item->update(['quantity' => $newQuantity]);
                } else {
                    $cart->items()->create(['product_id' => $freshProduct->id, 'quantity' => $newQuantity]);
                }
            });
        } else {
            $freshProduct = Product::query()->findOrFail($product->id);
            $this->ensureAvailable($freshProduct);
            $sessionItems = $request->session()->get('cart.items', []);
            $newQuantity = ((int) ($sessionItems[$freshProduct->id] ?? 0)) + $quantity;
            $this->ensureStock($freshProduct, $newQuantity);
            $sessionItems[$freshProduct->id] = $newQuantity;
            $request->session()->put('cart.items', $sessionItems);
        }

        return redirect()->route('cart.index')->with('status', 'Produk ditambahkan ke keranjang.');
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $input = $request->validate(['quantity' => ['required', 'integer', 'min:1', 'max:100000000']]);
        $quantity = (int) $input['quantity'];

        if ($request->user()) {
            DB::transaction(function () use ($request, $product, $quantity): void {
                User::query()->whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
                $freshProduct = Product::query()->whereKey($product->id)->lockForUpdate()->first();
                $this->ensureAvailable($freshProduct);
                $cart = $request->user()->cart;
                $item = $cart?->items()->where('product_id', $freshProduct->id)->firstOrFail();
                abort_unless($item instanceof CartItem, 404);
                $this->ensureStock($freshProduct, $quantity);
                $item->update(['quantity' => $quantity]);
            });
        } else {
            $freshProduct = Product::query()->findOrFail($product->id);
            $this->ensureAvailable($freshProduct);
            $this->ensureStock($freshProduct, $quantity);
            $sessionItems = $request->session()->get('cart.items', []);
            abort_unless(array_key_exists($freshProduct->id, $sessionItems), 404);
            $sessionItems[$freshProduct->id] = $quantity;
            $request->session()->put('cart.items', $sessionItems);
        }

        return redirect()->route('cart.index')->with('status', 'Jumlah produk diperbarui.');
    }

    public function destroy(Request $request, Product $product): RedirectResponse
    {
        if ($request->user()) {
            $cart = $request->user()->cart;
            $item = $cart?->items()->where('product_id', $product->id)->firstOrFail();
            abort_unless($item instanceof CartItem, 404);
            $item->delete();
        } else {
            $sessionItems = $request->session()->get('cart.items', []);
            unset($sessionItems[$product->id]);
            $request->session()->put('cart.items', $sessionItems);
        }

        return redirect()->route('cart.index')->with('status', 'Produk dihapus dari keranjang.');
    }

    private function databaseItems(?Cart $cart): array
    {
        return ($cart?->items ?? collect())
            ->filter(fn (CartItem $item) => $item->product !== null)
            ->map(fn (CartItem $item) => $this->cartLine($item->product, $item->quantity))
            ->values()
            ->all();
    }

    private function sessionItems(Request $request): array
    {
        $sessionItems = $request->session()->get('cart.items', []);
        if (! is_array($sessionItems) || $sessionItems === []) {
            return [];
        }

        $products = Product::with('category')->whereIn('id', array_keys($sessionItems))->get()->keyBy('id');
        $lines = [];
        $validItems = [];

        foreach ($sessionItems as $productId => $quantity) {
            if (! is_numeric($quantity) || (int) $quantity < 1 || ! $products->has((int) $productId)) {
                continue;
            }

            $quantity = (int) $quantity;
            $product = $products->get((int) $productId);
            $validItems[$productId] = $quantity;
            $lines[] = $this->cartLine($product, $quantity);
        }

        if ($validItems !== $sessionItems) {
            $request->session()->put('cart.items', $validItems);
        }

        return $lines;
    }

    private function cartLine(Product $product, int $quantity): array
    {
        $unitPriceCents = (int) round((float) $product->price * 100);

        return [
            'product' => $product,
            'quantity' => $quantity,
            'unit_price_cents' => $unitPriceCents,
            'subtotal_cents' => $unitPriceCents * $quantity,
            'available' => $product->is_active && $product->stock >= $quantity && $product->stock > 0,
        ];
    }

    private function ensureAvailable(?Product $product): void
    {
        abort_unless($product && $product->is_active, 404);

        if ($product->stock < 1) {
            throw ValidationException::withMessages(['quantity' => 'Produk sedang tidak memiliki stok.']);
        }
    }

    private function ensureStock(Product $product, int $quantity): void
    {
        if ($quantity > $product->stock) {
            throw ValidationException::withMessages([
                'quantity' => "Stok tersedia hanya {$product->stock} unit.",
            ]);
        }
    }
}
