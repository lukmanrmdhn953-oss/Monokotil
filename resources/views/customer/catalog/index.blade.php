@extends('layouts.customer')
@section('title', 'Katalog Kopi')
@section('content')
<div><p class="text-xs font-semibold tracking-[0.2em] text-emerald-800">PILIHAN KAMI</p><h1 class="mt-2 text-3xl font-semibold sm:text-4xl">Katalog kopi</h1><p class="mt-3 max-w-2xl text-stone-600">Temukan kopi pilihan untuk ritual seduh harianmu.</p></div>
@if (session('status'))<p class="mt-5 rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-900">{{ session('status') }}</p>@endif
@error('quantity')<p class="mt-5 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-900">{{ $message }}</p>@enderror
<form method="GET" action="{{ route('catalog.index') }}" class="mt-7 grid gap-3 rounded-2xl border border-stone-200 bg-white p-4 sm:grid-cols-[1fr_240px_auto] sm:items-end sm:p-5">
    <div><label for="q" class="mb-2 block text-xs font-semibold uppercase tracking-wide text-stone-600">Cari produk</label><input id="q" name="q" type="search" value="{{ $filters['q'] ?? '' }}" placeholder="Nama produk" class="w-full rounded-xl border border-stone-300 px-4 py-3 focus:border-emerald-800 focus:outline-none"></div>
    <div><label for="category" class="mb-2 block text-xs font-semibold uppercase tracking-wide text-stone-600">Kategori</label><select id="category" name="category" class="w-full rounded-xl border border-stone-300 bg-white px-4 py-3 focus:border-emerald-800 focus:outline-none"><option value="">Semua kategori</option>@foreach ($categories as $category)<option value="{{ $category->slug }}" @selected(($filters['category'] ?? '') === $category->slug)>{{ $category->name }}</option>@endforeach</select></div>
    <button class="rounded-full bg-emerald-950 px-6 py-3 text-sm font-semibold text-white hover:bg-emerald-900">Terapkan</button>
</form>
<div class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
    @forelse ($products as $product)
        <article class="overflow-hidden rounded-2xl border border-stone-200 bg-white">
            <a href="{{ route('catalog.show', $product->slug) }}" class="block">
                <x-product-image :path="$product->image_path" :alt="$product->name" :label="'Monokotil · '.$product->product_type" class="aspect-[4/3] w-full object-cover" fallback-class="flex aspect-[4/3] items-center justify-center bg-gradient-to-br from-amber-100 via-stone-100 to-emerald-100 p-4 text-center font-serif text-lg italic text-emerald-950" />
                <div class="p-5"><p class="text-xs font-semibold uppercase tracking-wider text-emerald-800">{{ $product->category->name }}</p><h2 class="mt-2 text-lg font-semibold">{{ $product->name }}</h2><p class="mt-2 line-clamp-2 text-sm leading-6 text-stone-600">{{ $product->description }}</p><div class="mt-5 flex items-center justify-between gap-3"><span class="font-semibold">Rp{{ number_format((float) $product->price, 0, ',', '.') }}</span><span class="text-xs text-stone-500">Stok {{ $product->stock }}</span></div></div>
            </a>
            <div class="flex flex-wrap gap-2 px-5 pb-5">
                <form method="POST" action="{{ route('cart.store', $product) }}">@csrf<input type="hidden" name="quantity" value="1"><button class="rounded-full bg-emerald-950 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-900">Tambah ke cart</button></form>
                @auth<form method="POST" action="{{ route('wishlist.store', $product) }}">@csrf<button aria-label="Simpan {{ $product->name }} ke wishlist" class="rounded-full border border-stone-300 px-4 py-2 text-sm font-medium text-stone-700 hover:bg-stone-50">Simpan</button></form>@endauth
            </div>
        </article>
    @empty
        <div class="rounded-2xl border border-dashed border-stone-300 bg-white p-8 text-sm text-stone-600 sm:col-span-2 lg:col-span-3 xl:col-span-4">Belum ada produk aktif yang tersedia untuk pilihan ini.</div>
    @endforelse
</div>
<div class="mt-7">{{ $products->links() }}</div>
@endsection
