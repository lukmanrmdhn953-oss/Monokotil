@extends('layouts.customer')
@section('title', $product->name)
@section('content')
<a href="{{ route('catalog.index') }}" class="text-sm font-medium text-emerald-900 underline underline-offset-4">← Kembali ke katalog</a>
@if (session('status'))<p class="mt-5 rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-900">{{ session('status') }}</p>@endif
@error('quantity')<p class="mt-5 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-900">{{ $message }}</p>@enderror
<article class="mt-6 grid overflow-hidden rounded-3xl border border-stone-200 bg-white lg:grid-cols-2">
    <div class="min-h-72 bg-stone-100">
        <x-product-image :path="$product->image_path" :alt="$product->name" :label="'Monokotil · '.$product->product_type" class="h-full min-h-72 w-full object-cover" fallback-class="flex h-full min-h-72 items-center justify-center bg-gradient-to-br from-amber-100 via-stone-100 to-emerald-100 p-8 text-center font-serif text-2xl italic text-emerald-950" />
    </div>
    <div class="p-7 sm:p-10 lg:p-12">
        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-emerald-800">{{ $product->category->name }} · {{ $product->product_type }}</p>
        <h1 class="mt-3 text-3xl font-semibold sm:text-4xl">{{ $product->name }}</h1>
        <p class="mt-4 text-2xl font-semibold text-emerald-950">Rp{{ number_format((float) $product->price, 0, ',', '.') }}</p>
        <p class="mt-6 whitespace-pre-line leading-7 text-stone-600">{{ $product->description }}</p>
        <div class="mt-7 flex flex-wrap items-end gap-3">
            <form method="POST" action="{{ route('cart.store', $product) }}" class="flex items-end gap-2">@csrf<div><label for="quantity" class="mb-1 block text-xs font-medium text-stone-600">Jumlah</label><input id="quantity" name="quantity" type="number" min="1" max="{{ $product->stock }}" value="1" required class="w-24 rounded-lg border border-stone-300 px-3 py-2"></div><button class="rounded-full bg-emerald-950 px-5 py-3 text-sm font-semibold text-white hover:bg-emerald-900">Tambah ke cart</button></form>
            @auth<form method="POST" action="{{ route('wishlist.store', $product) }}">@csrf<button class="rounded-full border border-stone-300 px-5 py-3 text-sm font-semibold hover:bg-stone-50">Simpan ke wishlist</button></form>@else<a href="{{ route('login') }}" class="text-sm font-medium text-emerald-900 underline underline-offset-4">Masuk untuk menyimpan wishlist</a>@endauth
        </div>
        <dl class="mt-8 grid grid-cols-2 gap-4 border-t border-stone-200 pt-6 text-sm">
            <div><dt class="text-xs uppercase tracking-wide text-stone-500">Origin</dt><dd class="mt-1 font-medium">{{ $product->origin ?: 'Tidak dicantumkan' }}</dd></div>
            <div><dt class="text-xs uppercase tracking-wide text-stone-500">Berat</dt><dd class="mt-1 font-medium">{{ $product->weight_grams ? number_format($product->weight_grams).' g' : 'Tidak dicantumkan' }}</dd></div>
            <div><dt class="text-xs uppercase tracking-wide text-stone-500">Roasting</dt><dd class="mt-1 font-medium">{{ $product->roast_level ?: 'Tidak dicantumkan' }}</dd></div>
            <div><dt class="text-xs uppercase tracking-wide text-stone-500">Ketersediaan</dt><dd class="mt-1 font-medium">Tersedia · {{ $product->stock }} unit</dd></div>
            <div><dt class="text-xs uppercase tracking-wide text-stone-500">Kode produk</dt><dd class="mt-1 font-medium">{{ $product->sku }}</dd></div>
        </dl>
    </div>
</article>
@endsection
