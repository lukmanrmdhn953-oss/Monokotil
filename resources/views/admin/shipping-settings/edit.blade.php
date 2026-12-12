@extends('layouts.admin')
@section('title', 'Pengaturan Pengiriman')
@section('content')
<div><p class="text-xs font-semibold tracking-[0.2em] text-emerald-800">PENGATURAN TOKO</p><h1 class="mt-2 text-3xl font-semibold">Alamat asal pengiriman</h1><p class="mt-3 max-w-2xl text-sm leading-6 text-stone-600">Lengkapi alamat gudang untuk meminta tarif Biteship. Kota asal tetap Medan, Sumatera Utara.</p></div>
@if(session('status'))<p class="mt-5 rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-900">{{ session('status') }}</p>@endif
<form method="POST" action="{{ route('admin.shipping-settings.update') }}" class="mt-7 max-w-2xl space-y-5 rounded-2xl border border-stone-200 bg-white p-5 sm:p-7">
    @csrf @method('PUT')
    <div><label for="origin_name" class="mb-2 block text-sm font-medium">Nama toko/pengirim</label><input id="origin_name" name="origin_name" value="{{ old('origin_name', $settings->origin_name) }}" required maxlength="255" class="w-full rounded-xl border border-stone-300 px-4 py-3">@error('origin_name')<p class="mt-2 text-sm text-red-700">{{ $message }}</p>@enderror</div>
    <div><label for="origin_phone" class="mb-2 block text-sm font-medium">Nomor telepon pengirim</label><input id="origin_phone" name="origin_phone" value="{{ old('origin_phone', $settings->origin_phone) }}" required maxlength="30" class="w-full rounded-xl border border-stone-300 px-4 py-3">@error('origin_phone')<p class="mt-2 text-sm text-red-700">{{ $message }}</p>@enderror</div>
    <div><label for="origin_address" class="mb-2 block text-sm font-medium">Alamat lengkap gudang</label><textarea id="origin_address" name="origin_address" rows="3" required maxlength="3000" class="w-full rounded-xl border border-stone-300 px-4 py-3">{{ old('origin_address', $settings->origin_address) }}</textarea>@error('origin_address')<p class="mt-2 text-sm text-red-700">{{ $message }}</p>@enderror</div>
    <div><label for="origin_district" class="mb-2 block text-sm font-medium">Kecamatan</label><input id="origin_district" name="origin_district" value="{{ old('origin_district', $settings->origin_district) }}" required maxlength="255" class="w-full rounded-xl border border-stone-300 px-4 py-3">@error('origin_district')<p class="mt-2 text-sm text-red-700">{{ $message }}</p>@enderror</div>
    <div><label for="origin_postal_code" class="mb-2 block text-sm font-medium">Kode pos (5 digit)</label><input id="origin_postal_code" name="origin_postal_code" inputmode="numeric" value="{{ old('origin_postal_code', $settings->origin_postal_code) }}" required maxlength="5" class="w-full rounded-xl border border-stone-300 px-4 py-3">@error('origin_postal_code')<p class="mt-2 text-sm text-red-700">{{ $message }}</p>@enderror</div>
    <p class="rounded-xl bg-stone-100 p-4 text-sm text-stone-700">Medan, Sumatera Utara akan digunakan sebagai kota dan provinsi asal.</p>
    <button class="rounded-full bg-emerald-950 px-6 py-3 text-sm font-semibold text-white hover:bg-emerald-900">Simpan alamat asal</button>
</form>
@endsection
