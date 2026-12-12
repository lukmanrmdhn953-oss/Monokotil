<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\WishlistItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WishlistController extends Controller
{
    public function index(Request $request): View
    {
        $items = $request->user()->wishlist?->items()->with('product.category')->latest()->get() ?? collect();

        return view('customer.wishlist.index', compact('items'));
    }

    public function store(Request $request, Product $product): RedirectResponse
    {
        abort_unless($product->is_active, 404);

        $wishlist = $request->user()->wishlist()->firstOrCreate([]);
        $wishlist->products()->syncWithoutDetaching([$product->id]);

        return back()->with('status', 'Produk tersimpan di wishlist.');
    }

    public function destroy(Request $request, int $wishlistItem): RedirectResponse
    {
        $item = $request->user()->wishlist?->items()->whereKey($wishlistItem)->firstOrFail();
        abort_unless($item instanceof WishlistItem, 404);
        $item->delete();

        return redirect()->route('wishlist.index')->with('status', 'Produk dihapus dari wishlist.');
    }
}
