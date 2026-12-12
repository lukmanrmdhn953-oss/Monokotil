@extends('layouts.customer')

@section('title', 'Daftar')

@section('content')
<section class="mx-auto max-w-lg rounded-3xl border border-stone-200 bg-white p-7 sm:p-10">
    <p class="text-xs font-semibold tracking-[0.2em] text-emerald-800">GABUNG DENGAN MONOKOTIL</p>
    <h1 class="mt-3 text-3xl font-semibold">Buat akun</h1>
    <form class="mt-8 space-y-5" method="POST" action="{{ route('register.store') }}">
        @csrf
        <div><label for="name" class="mb-2 block text-sm font-medium">Nama</label><input id="name" name="name" type="text" value="{{ old('name') }}" required autocomplete="name" class="w-full rounded-xl border border-stone-300 px-4 py-3 outline-none focus:border-emerald-800 focus:ring-2 focus:ring-emerald-800/15">@error('name')<p class="mt-2 text-sm text-red-700">{{ $message }}</p>@enderror</div>
        <div><label for="email" class="mb-2 block text-sm font-medium">Email</label><input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email" class="w-full rounded-xl border border-stone-300 px-4 py-3 outline-none focus:border-emerald-800 focus:ring-2 focus:ring-emerald-800/15">@error('email')<p class="mt-2 text-sm text-red-700">{{ $message }}</p>@enderror</div>
        <div><label for="password" class="mb-2 block text-sm font-medium">Kata sandi</label><input id="password" name="password" type="password" required autocomplete="new-password" class="w-full rounded-xl border border-stone-300 px-4 py-3 outline-none focus:border-emerald-800 focus:ring-2 focus:ring-emerald-800/15">@error('password')<p class="mt-2 text-sm text-red-700">{{ $message }}</p>@enderror</div>
        <div><label for="password_confirmation" class="mb-2 block text-sm font-medium">Ulangi kata sandi</label><input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="w-full rounded-xl border border-stone-300 px-4 py-3 outline-none focus:border-emerald-800 focus:ring-2 focus:ring-emerald-800/15"></div>
        <button class="w-full rounded-full bg-emerald-950 px-5 py-3 font-semibold text-white hover:bg-emerald-900">Daftar sebagai customer</button>
    </form>
    <p class="mt-6 text-sm text-stone-600">Sudah punya akun? <a class="font-semibold text-emerald-900 underline underline-offset-4" href="{{ route('login') }}">Masuk</a></p>
</section>
@endsection
