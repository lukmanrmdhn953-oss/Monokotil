<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Monokotil') · Monokotil</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-stone-50 font-sans text-stone-900 antialiased">
    <header class="border-b border-stone-200 bg-white">
        <nav class="mx-auto flex max-w-7xl items-center justify-between px-5 py-4 sm:px-8" aria-label="Navigasi utama">
            <a href="{{ route('home') }}" class="text-base font-bold tracking-[0.14em] text-emerald-950 sm:text-xl sm:tracking-[0.2em]">MONOKOTIL</a>
            <div class="flex flex-wrap items-center justify-end gap-x-2 gap-y-1 sm:gap-x-6">
                <a class="text-xs font-medium text-stone-700 hover:text-emerald-900 sm:text-sm" href="{{ route('catalog.index') }}">Katalog</a>
                <a class="text-xs font-medium text-stone-700 hover:text-emerald-900 sm:text-sm" href="{{ route('cart.index') }}">Cart</a>
                @auth
                    <a class="text-xs font-medium text-stone-700 hover:text-emerald-900 sm:text-sm" href="{{ route('wishlist.index') }}">Wishlist</a>
                    <a class="text-xs font-medium text-stone-700 hover:text-emerald-900 sm:text-sm" href="{{ route('orders.index') }}">Pesanan</a>
                    <a class="text-xs text-stone-600 sm:text-sm" href="{{ route('addresses.index') }}">Akun</a>
                    <form method="POST" action="{{ route('logout') }}">@csrf<button class="rounded-full border border-stone-300 px-4 py-2 text-sm font-medium hover:bg-stone-100">Keluar</button></form>
                @else
                    <a class="text-xs font-medium text-stone-700 hover:text-emerald-900 sm:text-sm" href="{{ route('login') }}">Wishlist</a>
                    <a class="text-xs font-medium text-stone-700 hover:text-emerald-900 sm:text-sm" href="{{ route('login') }}">Pesanan</a>
                    <a class="text-xs text-stone-600 sm:text-sm" href="{{ route('login') }}">Akun</a>
                    <a class="text-xs font-medium text-stone-700 hover:text-emerald-900 sm:text-sm" href="{{ route('login') }}">Masuk</a>
                    <a class="rounded-full bg-emerald-950 px-3 py-2 text-xs font-medium text-white hover:bg-emerald-900 sm:px-4 sm:text-sm" href="{{ route('register') }}">Daftar</a>
                @endauth
            </div>
        </nav>
    </header>
    <main class="mx-auto w-full max-w-7xl px-5 py-10 sm:px-8 sm:py-16">@yield('content')</main>
    <footer class="border-t border-stone-200 px-5 py-6 text-center text-xs tracking-wide text-stone-500">KOPI PILIHAN, DIRACIK DENGAN PERHATIAN · MEDAN, INDONESIA</footer>
</body>
</html>
