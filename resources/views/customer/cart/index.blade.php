@extends('layouts.customer')
@section('title', 'Keranjang')
@section('content')
<div><p class="text-xs font-semibold tracking-[0.2em] text-emerald-800">PILIHAN SEMENTARA</p><h1 class="mt-2 text-3xl font-semibold sm:text-4xl">Keranjang belanja</h1><p class="mt-3 text-sm text-stone-600">Harga dan subtotal dihitung dari harga produk saat ini. Stok belum dikurangi.</p></div>
@if (session('status'))<p class="mt-5 rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-900">{{ session('status') }}</p>@endif
@error('quantity')<p class="mt-5 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-900">{{ $message }}</p>@enderror
@if ($items === [])
    <div class="mt-8 rounded-2xl border border-dashed border-stone-300 bg-white p-8 text-center sm:p-12"><p class="text-stone-600">Keranjangmu masih kosong.</p><a href="{{ route('catalog.index') }}" class="mt-5 inline-flex rounded-full bg-emerald-950 px-6 py-3 text-sm font-semibold text-white hover:bg-emerald-900">Lihat katalog</a></div>
@else
    <div class="mt-8 grid items-start gap-6 lg:grid-cols-[1fr_320px]">
        <div class="space-y-4">
            @foreach ($items as $item)
                <article class="grid gap-4 rounded-2xl border border-stone-200 bg-white p-4 sm:grid-cols-[120px_1fr] sm:p-5">
                    <x-product-image :path="$item['product']->image_path" :alt="$item['product']->name" :label="$item['product']->product_type" class="aspect-square w-full rounded-xl object-cover sm:w-[120px]" fallback-class="flex aspect-square w-full items-center justify-center rounded-xl bg-gradient-to-br from-amber-100 to-emerald-100 p-3 text-center font-serif text-sm italic text-emerald-950 sm:w-[120px]" />
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-start justify-between gap-3"><div><p class="text-xs font-semibold uppercase tracking-wide text-emerald-800">{{ $item['product']->category->name }}</p><h2 class="mt-1 text-lg font-semibold">@if($item['product']->is_active && $item['product']->stock > 0)<a href="{{ route('catalog.show', $item['product']->slug) }}">{{ $item['product']->name }}</a>@else{{ $item['product']->name }}@endif</h2></div><span class="text-sm font-semibold">Rp{{ number_format($item['unit_price_cents'] / 100, 0, ',', '.') }}</span></div>
                        @unless ($item['available'])<p class="mt-2 text-sm text-amber-800">Produk tidak tersedia atau jumlah melebihi stok saat ini (tersedia {{ $item['product']->stock }}).</p>@endunless
                        <div class="mt-5 flex flex-wrap items-end justify-between gap-4">
                            <form method="POST" action="{{ route('cart.update', $item['product']->id) }}" class="flex items-end gap-2">@csrf @method('PATCH')<div><label for="quantity-{{ $item['product']->id }}" class="mb-1 block text-xs text-stone-500">Jumlah</label><input id="quantity-{{ $item['product']->id }}" name="quantity" type="number" min="1" max="{{ max(1, $item['product']->stock) }}" value="{{ $item['quantity'] }}" required class="w-24 rounded-lg border border-stone-300 px-3 py-2"></div><button class="rounded-full border border-stone-300 px-4 py-2 text-sm font-medium hover:bg-stone-50">Perbarui</button></form>
                            <div class="flex items-center gap-4"><p class="text-right text-sm text-stone-600">Subtotal <span class="ml-2 font-semibold text-stone-900">Rp{{ number_format($item['subtotal_cents'] / 100, 0, ',', '.') }}</span></p><form method="POST" action="{{ route('cart.destroy', $item['product']->id) }}">@csrf @method('DELETE')<button class="text-sm font-medium text-red-700 underline underline-offset-4">Hapus</button></form></div>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
        <aside class="rounded-2xl border border-stone-200 bg-white p-5 sm:p-6"><h2 class="text-lg font-semibold">Ringkasan</h2><div class="mt-5 flex justify-between border-t border-stone-200 pt-4"><span class="text-sm text-stone-600">Subtotal</span><strong>Rp{{ number_format($totalCents / 100, 0, ',', '.') }}</strong></div><p class="mt-4 text-xs leading-5 text-stone-500">Belum termasuk ongkir. Harga dan stok akan divalidasi kembali saat checkout.</p>@if($canCheckout)<a href="{{ route('checkout.index') }}" class="mt-5 inline-flex w-full justify-center rounded-full bg-emerald-950 px-6 py-3 text-sm font-semibold text-white hover:bg-emerald-900">Lanjut ke checkout</a>@else<p class="mt-5 rounded-xl bg-amber-50 p-3 text-sm text-amber-900">Perbarui jumlah atau hapus produk yang tidak tersedia sebelum checkout.</p>@endif<a href="{{ route('catalog.index') }}" class="mt-4 inline-flex text-sm font-medium text-emerald-900 underline underline-offset-4">Lanjut melihat katalog</a></aside>
    </div>
@endif
@endsection
