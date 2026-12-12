@extends('layouts.customer')
@section('title', 'Pesanan Saya')
@section('content')
<div><p class="text-xs font-semibold tracking-[0.2em] text-emerald-800">AKUN</p><h1 class="mt-2 text-3xl font-semibold sm:text-4xl">Pesanan saya</h1></div>
@if (session('status'))<p class="mt-5 rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-900">{{ session('status') }}</p>@endif
@if($orders->isEmpty())<div class="mt-8 rounded-2xl border border-dashed border-stone-300 bg-white p-8 text-center"><p class="text-stone-600">Belum ada pesanan.</p><a href="{{ route('catalog.index') }}" class="mt-5 inline-flex rounded-full bg-emerald-950 px-6 py-3 text-sm font-semibold text-white">Lihat katalog</a></div>
@else<div class="mt-7 space-y-4">@foreach($orders as $order)<article class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-stone-200 bg-white p-5"><div><p class="text-xs font-semibold uppercase tracking-wide text-emerald-800">{{ $order->order_number }}</p><p class="mt-2 text-sm text-stone-600">{{ $order->created_at->format('d M Y, H:i') }} · {{ $order->status }} · pembayaran {{ $order->payment_status }}</p><p class="mt-2 font-semibold">Rp{{ number_format((float) $order->total, 0, ',', '.') }}</p></div><a href="{{ route('orders.show', $order->order_number) }}" class="rounded-full border border-stone-300 px-5 py-2 text-sm font-medium hover:bg-stone-50">Lihat detail</a></article>@endforeach</div><div class="mt-6">{{ $orders->links() }}</div>@endif
@endsection
