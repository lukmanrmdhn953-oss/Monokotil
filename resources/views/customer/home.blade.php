@extends('layouts.customer')

@section('title', 'Kopi Pilihan dari Nusantara')

@section('content')
<section class="grid items-center gap-10 rounded-3xl bg-emerald-950 px-7 py-12 text-white sm:px-12 sm:py-16 lg:grid-cols-[1.2fr_0.8fr]">
    <div>
        <p class="mb-4 text-xs font-semibold tracking-[0.24em] text-amber-300">KOPI PILIHAN · MEDAN</p>
        <h1 class="max-w-2xl text-4xl font-semibold leading-tight sm:text-5xl">Awali harimu dengan cerita dari secangkir kopi.</h1>
        <p class="mt-5 max-w-xl text-base leading-7 text-emerald-100">Monokotil merayakan biji kopi pilihan dan tangan-tangan yang menumbuhkannya.</p>
        <div class="mt-8 flex flex-wrap gap-3">
            <a href="{{ route('catalog.index') }}" class="rounded-full bg-amber-300 px-6 py-3 text-sm font-semibold text-emerald-950 hover:bg-amber-200">Jelajahi katalog</a>
            @auth<a href="{{ route('customer.dashboard') }}" class="rounded-full border border-white/40 px-6 py-3 text-sm font-semibold hover:bg-white/10">Lihat akun</a>
            @else<a href="{{ route('register') }}" class="rounded-full border border-white/40 px-6 py-3 text-sm font-semibold hover:bg-white/10">Buat akun</a>@endauth
        </div>
    </div>
    <div class="flex min-h-48 items-center justify-center rounded-2xl border border-white/15 bg-white/5 p-8 text-center">
        <p class="font-serif text-2xl italic leading-relaxed text-amber-100">“Setiap biji punya asal.<br>Setiap seduhan punya cerita.”</p>
    </div>
</section>
@endsection
