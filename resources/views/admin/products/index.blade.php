@extends('layouts.admin')
@section('title', 'Produk')
@section('content')
<div class="flex flex-wrap items-end justify-between gap-4">
    <div><p class="text-xs font-semibold tracking-[0.2em] text-emerald-800">KATALOG</p><h1 class="mt-2 text-3xl font-semibold">Produk</h1></div>
    <a href="{{ route('admin.products.create') }}" class="rounded-full bg-emerald-950 px-5 py-3 text-sm font-semibold text-white hover:bg-emerald-900">Tambah produk</a>
</div>
@if (session('status'))<p class="mt-5 rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-900">{{ session('status') }}</p>@endif
<div class="mt-7 overflow-hidden rounded-2xl border border-stone-200 bg-white">
    <div class="overflow-x-auto"><table class="w-full min-w-[850px] text-left text-sm">
        <thead class="bg-stone-100 text-xs uppercase tracking-wide text-stone-600"><tr><th class="px-5 py-4">Produk</th><th class="px-5 py-4">SKU</th><th class="px-5 py-4">Kategori</th><th class="px-5 py-4">Harga</th><th class="px-5 py-4">Stok</th><th class="px-5 py-4">Status</th><th class="px-5 py-4">Aksi</th></tr></thead>
        <tbody class="divide-y divide-stone-100">
            @forelse ($products as $product)
                <tr><td class="px-5 py-4 font-medium">{{ $product->name }}</td><td class="px-5 py-4 text-stone-600">{{ $product->sku }}</td><td class="px-5 py-4">{{ $product->category->name }}</td><td class="px-5 py-4">Rp{{ number_format((float) $product->price, 0, ',', '.') }}</td><td class="px-5 py-4">{{ $product->stock }}</td><td class="px-5 py-4"><span class="rounded-full px-3 py-1 text-xs font-medium {{ $product->is_active ? 'bg-emerald-100 text-emerald-900' : 'bg-stone-200 text-stone-700' }}">{{ $product->is_active ? 'Aktif' : 'Nonaktif' }}</span></td><td class="px-5 py-4"><div class="flex gap-3"><a class="font-medium text-emerald-900 underline" href="{{ route('admin.products.edit', $product) }}">Edit</a><form method="POST" action="{{ route('admin.products.destroy', $product) }}" onsubmit="return confirm('Hapus produk ini?')">@csrf @method('DELETE')<button class="font-medium text-red-700 underline">Hapus</button></form></div></td></tr>
            @empty<tr><td colspan="7" class="px-5 py-10 text-center text-stone-500">Belum ada produk.</td></tr>@endforelse
        </tbody>
    </table></div>
</div>
<div class="mt-5">{{ $products->links() }}</div>
@endsection
