@extends('layouts.customer')

@section('title', 'Masuk')

@section('content')
<section class="mx-auto max-w-lg rounded-3xl border border-stone-200 bg-white p-7 sm:p-10">
    <p class="text-xs font-semibold tracking-[0.2em] text-emerald-800">SELAMAT DATANG KEMBALI</p>
    <h1 class="mt-3 text-3xl font-semibold">Masuk ke akun</h1>
    <form class="mt-8 space-y-5" method="POST" action="{{ route('login.store') }}">
        @csrf
        <div><label for="email" class="mb-2 block text-sm font-medium">Email</label><input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="email" class="w-full rounded-xl border border-stone-300 px-4 py-3 outline-none focus:border-emerald-800 focus:ring-2 focus:ring-emerald-800/15">@error('email')<p class="mt-2 text-sm text-red-700">{{ $message }}</p>@enderror</div>
        <div><label for="password" class="mb-2 block text-sm font-medium">Kata sandi</label><input id="password" name="password" type="password" required autocomplete="current-password" class="w-full rounded-xl border border-stone-300 px-4 py-3 outline-none focus:border-emerald-800 focus:ring-2 focus:ring-emerald-800/15">@error('password')<p class="mt-2 text-sm text-red-700">{{ $message }}</p>@enderror</div>
        <label class="flex items-center gap-2 text-sm text-stone-600"><input name="remember" type="checkbox" value="1" class="rounded border-stone-300 text-emerald-900 focus:ring-emerald-800">Ingat saya</label>
        <button class="w-full rounded-full bg-emerald-950 px-5 py-3 font-semibold text-white hover:bg-emerald-900">Masuk</button>
    </form>
    <p class="mt-6 text-sm text-stone-600">Belum punya akun? <a class="font-semibold text-emerald-900 underline underline-offset-4" href="{{ route('register') }}">Daftar di sini</a></p>
</section>
@endsection
