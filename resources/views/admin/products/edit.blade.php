@extends('layouts.admin')
@section('title', 'Edit Produk')
@section('content')
<div class="mx-auto max-w-3xl"><a class="text-sm text-emerald-900 underline" href="{{ route('admin.products.index') }}">← Kembali ke produk</a><h1 class="mt-4 text-3xl font-semibold">Edit produk</h1>
    <form method="POST" action="{{ route('admin.products.update', $product) }}" enctype="multipart/form-data" class="mt-7 space-y-5 rounded-2xl border border-stone-200 bg-white p-6 sm:p-8">@csrf @method('PUT')
        @include('admin.products.form')
        <button class="rounded-full bg-emerald-950 px-6 py-3 text-sm font-semibold text-white hover:bg-emerald-900">Simpan perubahan</button>
    </form>
</div>
@endsection
