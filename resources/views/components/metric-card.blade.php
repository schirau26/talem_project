@props([
    'label',
    'value',
    'hint' => null,
    'icon' => 'spark',
    'tone' => 'navy',
])

@php
    $tones = [
        'navy' => 'bg-navy text-white',
        'red' => 'bg-brand-red text-white',
        'soft' => 'bg-navy/10 text-navy',
    ];
    $iconWrap = $tones[$tone] ?? $tones['navy'];
@endphp

<article {{ $attributes->merge(['class' => 'ui-card p-5']) }}>
    <div class="flex items-start justify-between gap-3">
        <p class="text-sm font-medium text-navy/60">{{ $label }}</p>
        <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl {{ $iconWrap }}">
            <x-icon :name="$icon" class="h-5 w-5" />
        </span>
    </div>
    <p class="mt-3 font-display text-3xl font-bold text-navy" data-count-up>{{ $value }}</p>
    @if ($hint)
        <p class="mt-1 text-sm text-navy/55">{{ $hint }}</p>
    @endif
</article>
