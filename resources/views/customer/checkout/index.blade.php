@extends('layouts.customer')
@section('title', 'Checkout')
@section('content')
<div><p class="text-xs font-semibold tracking-[0.2em] text-emerald-800">LANGKAH BERIKUTNYA</p><h1 class="mt-2 text-3xl font-semibold sm:text-4xl">Checkout</h1><p class="mt-3 max-w-2xl text-sm leading-6 text-stone-600">Pilih penerima dan layanan pengiriman, lalu lanjutkan ke pembayaran Midtrans Sandbox.</p></div>
@if ($errors->has('cart'))<p class="mt-5 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-800">{{ $errors->first('cart') }}</p>@endif
@if ($errors->has('shipping_service'))<p class="mt-5 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-800">{{ $errors->first('shipping_service') }}</p>@endif
<form method="POST" action="{{ route('checkout.store') }}" data-subtotal-cents="{{ $subtotalCents }}" data-shipping-rates-url="{{ route('checkout.shipping-rates') }}" class="mt-7 grid items-start gap-6 lg:grid-cols-[1fr_360px]">
    @csrf
    <div class="space-y-6">
        <section class="rounded-2xl border border-stone-200 bg-white p-5 sm:p-7">
            <h2 class="text-lg font-semibold">Data penerima</h2>
            @if ($addresses->isNotEmpty())
                <p class="mt-2 text-sm text-stone-600">Pilih alamat tersimpan. Detail alamat akan disalin sebagai snapshot pesanan.</p>
                <div class="mt-5 space-y-3">
                    @foreach ($addresses as $address)
                        <label class="flex cursor-pointer gap-3 rounded-xl border border-stone-200 p-4 hover:border-emerald-800"><input type="radio" name="address_id" value="{{ $address->id }}" @checked((string) old('address_id', $primaryAddressId) === (string) $address->id) required class="mt-1 text-emerald-900 focus:ring-emerald-800"><span><span class="font-semibold">{{ $address->recipient_name }}</span>@if($address->is_primary)<span class="ml-2 rounded-full bg-emerald-100 px-2 py-1 text-[10px] font-semibold text-emerald-900">UTAMA</span>@endif<span class="mt-1 block text-sm text-stone-600">{{ $address->phone }} · {{ $address->full_address }}</span><span class="mt-1 block text-sm text-stone-600">{{ $address->district }}, {{ $address->city }}, {{ $address->province }} {{ $address->postal_code }}</span></span></label>
                    @endforeach
                </div>
                @error('address_id')<p class="mt-3 text-sm text-red-700">{{ $message }}</p>@enderror
                <a href="{{ route('addresses.create') }}" class="mt-4 inline-flex text-sm font-medium text-emerald-900 underline underline-offset-4">Tambah alamat di akun</a>
            @else
                @if(auth()->check())<p class="mt-2 text-sm text-stone-600">Akunmu belum memiliki alamat tersimpan. Isi alamat penerima untuk pesanan ini.</p>@else<p class="mt-2 text-sm text-stone-600">Checkout sebagai tamu. Simpan tautan akses pesanan setelah transaksi dibuat.</p>@endif
                <div class="mt-5 grid gap-4 sm:grid-cols-2">
                    <div><label for="recipient_name" class="mb-2 block text-sm font-medium">Nama penerima</label><input id="recipient_name" name="recipient_name" value="{{ old('recipient_name') }}" required maxlength="255" autocomplete="name" class="w-full rounded-xl border border-stone-300 px-4 py-3">@error('recipient_name')<p class="mt-2 text-sm text-red-700">{{ $message }}</p>@enderror</div>
                    <div><label for="phone" class="mb-2 block text-sm font-medium">Nomor telepon</label><input id="phone" name="phone" type="tel" value="{{ old('phone') }}" required maxlength="30" autocomplete="tel" class="w-full rounded-xl border border-stone-300 px-4 py-3">@error('phone')<p class="mt-2 text-sm text-red-700">{{ $message }}</p>@enderror</div>
                    <div><label for="province" class="mb-2 block text-sm font-medium">Provinsi</label><input id="province" name="province" value="{{ old('province') }}" required maxlength="255" class="w-full rounded-xl border border-stone-300 px-4 py-3">@error('province')<p class="mt-2 text-sm text-red-700">{{ $message }}</p>@enderror</div>
                    <div><label for="city" class="mb-2 block text-sm font-medium">Kota atau kabupaten</label><input id="city" name="city" value="{{ old('city') }}" required maxlength="255" class="w-full rounded-xl border border-stone-300 px-4 py-3">@error('city')<p class="mt-2 text-sm text-red-700">{{ $message }}</p>@enderror</div>
                    <div><label for="district" class="mb-2 block text-sm font-medium">Kecamatan</label><input id="district" name="district" value="{{ old('district') }}" required maxlength="255" class="w-full rounded-xl border border-stone-300 px-4 py-3">@error('district')<p class="mt-2 text-sm text-red-700">{{ $message }}</p>@enderror</div>
                    <div><label for="postal_code" class="mb-2 block text-sm font-medium">Kode pos</label><input id="postal_code" name="postal_code" inputmode="numeric" value="{{ old('postal_code') }}" required maxlength="5" autocomplete="postal-code" pattern="[0-9]{5}" class="w-full rounded-xl border border-stone-300 px-4 py-3">@error('postal_code')<p class="mt-2 text-sm text-red-700">{{ $message }}</p>@enderror</div>
                </div>
                <div class="mt-4"><label for="full_address" class="mb-2 block text-sm font-medium">Alamat lengkap</label><textarea id="full_address" name="full_address" rows="3" required maxlength="3000" autocomplete="street-address" class="w-full rounded-xl border border-stone-300 px-4 py-3">{{ old('full_address') }}</textarea>@error('full_address')<p class="mt-2 text-sm text-red-700">{{ $message }}</p>@enderror</div>
                <div class="mt-4"><label for="address_note" class="mb-2 block text-sm font-medium">Catatan alamat <span class="font-normal text-stone-500">(opsional)</span></label><textarea id="address_note" name="address_note" rows="2" maxlength="1000" class="w-full rounded-xl border border-stone-300 px-4 py-3">{{ old('address_note') }}</textarea>@error('address_note')<p class="mt-2 text-sm text-red-700">{{ $message }}</p>@enderror</div>
            @endif
        </section>
        <section class="rounded-2xl border border-stone-200 bg-white p-5 sm:p-7">
            <h2 class="text-lg font-semibold">Layanan pengiriman</h2>
            <p class="mt-2 text-sm text-stone-600">Tarif dan layanan berasal dari Biteship Testing API. Asal pengiriman Medan, Sumatera Utara.</p>
            <button type="button" data-fetch-shipping class="mt-4 rounded-full border border-emerald-900 px-5 py-3 text-sm font-semibold text-emerald-950 hover:bg-emerald-50">Hitung tarif Biteship</button>
            <p data-shipping-message aria-live="polite" class="mt-3 text-sm text-stone-600"></p>
            <div data-shipping-options class="mt-4 grid gap-3 sm:grid-cols-2"></div>
            @error('shipping_service')<p class="mt-3 text-sm text-red-700">{{ $message }}</p>@enderror
        </section>
    </div>
    <aside class="rounded-2xl border border-stone-200 bg-white p-5 sm:p-6">
        <h2 class="text-lg font-semibold">Ringkasan produk</h2>
        <div class="mt-4 divide-y divide-stone-100">@foreach($items as $item)<div class="flex items-center gap-3 py-3 text-sm"><x-product-image :path="$item['product']->image_path" :alt="$item['product']->name" :label="$item['product']->product_type" class="h-14 w-14 shrink-0 rounded-lg object-cover" fallback-class="flex h-14 w-14 shrink-0 items-center justify-center rounded-lg bg-gradient-to-br from-amber-100 to-emerald-100 p-1 text-center font-serif text-[10px] italic text-emerald-950" /><span class="min-w-0 flex-1"><span class="block font-medium">{{ $item['product']->name }}</span><span class="text-stone-500">{{ $item['quantity'] }} × Rp{{ number_format($item['unit_price_cents'] / 100, 0, ',', '.') }}</span>@unless($item['available'])<span class="mt-1 block text-xs text-red-700">Produk nonaktif atau stok berubah.</span>@endunless</span><span class="shrink-0 font-medium">Rp{{ number_format($item['subtotal_cents'] / 100, 0, ',', '.') }}</span></div>@endforeach</div>
        <dl class="mt-3 space-y-3 border-t border-stone-200 pt-4 text-sm"><div class="flex justify-between"><dt class="text-stone-600">Subtotal</dt><dd>Rp{{ number_format($subtotalCents / 100, 0, ',', '.') }}</dd></div><div class="flex justify-between gap-3"><dt class="text-stone-600">Ongkir</dt><dd data-shipping-cost>—</dd></div><div class="flex justify-between border-t border-stone-200 pt-3 font-semibold"><dt>Total</dt><dd data-order-total>—</dd></div></dl>
        <p class="mt-4 text-xs leading-5 text-stone-600">Biaya akan dihitung ulang di server sebelum pesanan disimpan. Metode pembayaran: transfer bank dan e-wallet melalui Midtrans Sandbox. COD tidak tersedia.</p>
        @unless($cartAvailable)<p class="mt-4 rounded-xl bg-red-50 p-3 text-sm text-red-800">Perbarui cart. Ada produk nonaktif atau jumlah yang melebihi stok.</p>@endunless
        <button data-submit-order disabled class="mt-6 w-full rounded-full bg-emerald-950 px-6 py-3 text-sm font-semibold text-white hover:bg-emerald-900 disabled:cursor-not-allowed disabled:bg-stone-400">Buat pesanan dan bayar</button>
        <a href="{{ route('cart.index') }}" class="mt-4 inline-flex text-sm font-medium text-emerald-900 underline underline-offset-4">Kembali ke cart</a>
    </aside>
</form>
@endsection
