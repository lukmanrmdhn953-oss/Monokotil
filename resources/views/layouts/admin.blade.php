<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin') · Monokotil</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-stone-100 font-sans text-stone-900 antialiased">
    <header class="bg-emerald-950 text-white">
        <nav class="mx-auto flex max-w-7xl items-center justify-between px-5 py-4 sm:px-8" aria-label="Navigasi admin">
            <a href="{{ route('admin.dashboard') }}" class="text-sm font-bold tracking-[0.1em] sm:text-lg sm:tracking-[0.16em]">MONOKOTIL <span class="ml-1 text-[10px] font-medium tracking-normal text-emerald-200 sm:ml-2 sm:text-xs">ADMIN</span></a>
            <div class="flex flex-wrap items-center justify-end gap-x-2 gap-y-1 sm:gap-x-6">
                <a class="text-xs text-emerald-100 hover:text-white sm:text-sm" href="{{ route('admin.products.index') }}">Produk</a>
                <a class="text-xs text-emerald-100 hover:text-white sm:text-sm" href="{{ route('admin.categories.index') }}">Kategori</a>
                <a class="text-xs text-emerald-100 hover:text-white sm:text-sm" href="{{ route('admin.orders.index') }}">Pesanan</a>
                <a class="text-xs text-emerald-100 hover:text-white sm:text-sm" href="{{ route('admin.shipping-settings.edit') }}">Pengiriman</a>
                <form method="POST" action="{{ route('logout') }}">@csrf<button class="rounded-full border border-white/30 px-3 py-2 text-xs hover:bg-white/10 sm:px-4 sm:text-sm">Keluar</button></form>
            </div>
        </nav>
    </header>
    <main class="mx-auto w-full max-w-7xl px-5 py-10 sm:px-8 sm:py-16">@yield('content')</main>
</body>
</html>
