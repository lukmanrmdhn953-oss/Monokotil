@props([
    'path' => null,
    'alt' => '',
    'label' => 'Monokotil · Kopi pilihan',
    'class' => 'w-full object-cover',
    'fallbackClass' => null,
])
@php
    $hasImage = is_string($path) && $path !== '' && \Illuminate\Support\Facades\Storage::disk('public')->exists($path);
    $fallbackClass ??= $class.' flex items-center justify-center bg-gradient-to-br from-amber-100 via-stone-100 to-emerald-100 p-4 text-center font-serif italic text-emerald-950';
@endphp
@if ($hasImage)
    <img src="{{ str_replace(' ', '%20', Storage::disk('public')->url($path)) }}" alt="{{ $alt }}" class="{{ $class }}" loading="lazy" decoding="async" data-product-image>
    <div class="{{ $fallbackClass }} hidden" role="img" aria-label="{{ $alt }}" hidden data-product-image-fallback>{{ $label }}</div>
@else
    <div class="{{ $fallbackClass }}" role="img" aria-label="{{ $alt }}">{{ $label }}</div>
@endif
