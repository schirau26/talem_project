@props([
    'size' => 'md',
    'withText' => false,
])

@php
    $sizes = [
        'sm' => 'h-10 w-10',
        'md' => 'h-14 w-14',
        'lg' => 'h-20 w-20',
        'xl' => 'h-28 w-28',
    ];
    $imageClass = $sizes[$size] ?? $sizes['md'];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-3']) }}>
    <img
        src="{{ asset('images/brand/logo.png') }}"
        alt="{{ $siteName ?? 'Talem Junior School' }} logo"
        class="{{ $imageClass }} object-contain drop-shadow-sm"
    >
    @if ($withText)
        <span class="flex flex-col leading-tight">
            <span class="font-display text-base font-bold text-current">{{ $siteName ?? 'Talem Junior School' }}</span>
            <span class="text-xs uppercase tracking-[0.18em] text-current/70">TOFVC</span>
        </span>
    @endif
</span>
