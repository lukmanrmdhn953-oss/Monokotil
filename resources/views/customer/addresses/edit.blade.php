@extends('layouts.customer')
@section('title', 'Edit Alamat')
@section('content')
<div class="mx-auto max-w-3xl"><a href="{{ route('addresses.index') }}" class="text-sm text-emerald-900 underline">← Kembali ke alamat</a><h1 class="mt-4 text-3xl font-semibold">Edit alamat</h1><form method="POST" action="{{ route('addresses.update', $address) }}" class="mt-7 space-y-5 rounded-2xl border border-stone-200 bg-white p-6 sm:p-8">@csrf @method('PUT') @include('customer.addresses.form')<button class="rounded-full bg-emerald-950 px-6 py-3 text-sm font-semibold text-white hover:bg-emerald-900">Simpan perubahan</button></form></div>
@endsection
