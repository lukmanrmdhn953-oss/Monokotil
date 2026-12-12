@extends('layouts.admin')

@section('title', 'Dashboard')

@section('content')
<section class="rounded-3xl border border-stone-200 bg-white p-7 sm:p-10">
    <p class="text-xs font-semibold tracking-[0.2em] text-emerald-800">RUANG ADMIN</p>
    <h1 class="mt-3 text-3xl font-semibold">Selamat datang, {{ auth()->user()->name }}.</h1>
    <p class="mt-3 max-w-xl leading-7 text-stone-600">Akses admin terverifikasi. Kerangka halaman administrasi Monokotil siap digunakan.</p>
</section>
@endsection
