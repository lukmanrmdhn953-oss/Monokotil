@extends('layouts.customer')
@section('title', 'Wishlist')
@section('content')
<div><p class="text-xs font-semibold tracking-[0.2em] text-emerald-800">SIMPANANMU</p><h1 class="mt-2 text-3xl font-semibold sm:text-4xl">Wishlist</h1></div>
@if (session('status'))<p class="mt-5 rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-900">{{ session('status') }}</p>@endif
@if ($items->isEmpty())
    <div class="mt-8 rounded-2xl border border-dashed border-stone-300 bg-white p-8 text-center sm:p-12"><p class="text-stone-600">Belum ada produk tersimpan.</p><a href="{{ route('catalog.index') }}" class="mt-5 inline-flex rounded-full bg-emerald-950 px-6 py-3 text-sm font-semibold text-white hover:bg-emerald-900">Jelajahi katalog</a></div>
@else
    <div class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
        @foreach ($items as $item)
            @php($product = $item->product)
            @continue(!$product)
            <article class="overflow-hidden rounded-2xl border border-stone-200 bg-white">
                <x-product-image :path="$product->image_path" :alt="$product->name" :label="$product->product_type" class="aspect-[4/3] w-full object-cover" fallback-class="flex aspect-[4/3] items-center justify-center bg-gradient-to-br from-amber-100 to-emerald-100 p-4 text-center font-serif italic text-emerald-950" />
                <div class="p-5"><p class="text-xs font-semibold uppercase tracking-wider text-emerald-800">{{ $product->category->name }}</p><h2 class="mt-2 text-lg font-semibold">{{ $product->name }}</h2><p class="mt-2 font-medium">Rp{{ number_format((float) $product->price, 0, ',', '.') }}</p>
                    @if (!$product->is_active)<p class="mt-2 text-xs text-amber-800">Produk sedang nonaktif.</p>@elseif($product->stock < 1)<p class="mt-2 text-xs text-amber-800">Stok sedang kosong.</p>@endif
                    <div class="mt-5 flex flex-wrap gap-3">@if($product->is_active && $product->stock > 0)<a href="{{ route('catalog.show', $product->slug) }}" class="rounded-full bg-emerald-950 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-900">Lihat produk</a>@endif<form method="POST" action="{{ route('wishlist.destroy', $item) }}">@csrf @method('DELETE')<button class="rounded-full border border-stone-300 px-4 py-2 text-sm font-medium hover:bg-stone-50">Hapus</button></form></div>
                </div>
            </article>
        @endforeach
    </div>
@endif
@endsection
