@extends('layouts.admin')
@section('title', 'Kategori Produk')
@section('content')
<div class="flex flex-wrap items-end justify-between gap-4">
    <div><p class="text-xs font-semibold tracking-[0.2em] text-emerald-800">KATALOG</p><h1 class="mt-2 text-3xl font-semibold">Kategori</h1></div>
    <a href="{{ route('admin.categories.create') }}" class="rounded-full bg-emerald-950 px-5 py-3 text-sm font-semibold text-white hover:bg-emerald-900">Tambah kategori</a>
</div>
@if (session('status'))<p class="mt-5 rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-900">{{ session('status') }}</p>@endif
@if (session('error'))<p class="mt-5 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-800">{{ session('error') }}</p>@endif
<div class="mt-7 overflow-hidden rounded-2xl border border-stone-200 bg-white">
    <div class="overflow-x-auto"><table class="w-full min-w-[640px] text-left text-sm">
        <thead class="bg-stone-100 text-xs uppercase tracking-wide text-stone-600"><tr><th class="px-5 py-4">Nama</th><th class="px-5 py-4">Slug</th><th class="px-5 py-4">Produk</th><th class="px-5 py-4">Aksi</th></tr></thead>
        <tbody class="divide-y divide-stone-100">
            @forelse ($categories as $category)
                <tr><td class="px-5 py-4 font-medium">{{ $category->name }}</td><td class="px-5 py-4 text-stone-600">{{ $category->slug }}</td><td class="px-5 py-4">{{ $category->products_count }}</td><td class="px-5 py-4"><div class="flex gap-3"><a class="font-medium text-emerald-900 underline" href="{{ route('admin.categories.edit', $category) }}">Edit</a><form method="POST" action="{{ route('admin.categories.destroy', $category) }}" onsubmit="return confirm('Hapus kategori ini?')">@csrf @method('DELETE')<button class="font-medium text-red-700 underline">Hapus</button></form></div></td></tr>
            @empty<tr><td colspan="4" class="px-5 py-10 text-center text-stone-500">Belum ada kategori.</td></tr>@endforelse
        </tbody>
    </table></div>
</div>
<div class="mt-5">{{ $categories->links() }}</div>
@endsection
