@props([
    'label',
    'value',
    'hint' => null,
    'icon' => 'spark',
    'tone' => 'navy',
    'variant' => 'default',
    'palette' => 'forest',
])

@php
    $tones = [
        'navy' => 'bg-navy text-white',
        'red' => 'bg-brand-red text-white',
        'soft' => 'bg-navy/10 text-navy',
    ];
    $iconWrap = $tones[$tone] ?? $tones['navy'];
    $isNature = $variant === 'nature';
    $naturePalettes = [
        'forest' => 'ui-card-nature-forest',
        'sky' => 'ui-card-nature-sky',
        'leaf' => 'ui-card-nature-leaf',
        'clay' => 'ui-card-nature-clay',
        'moss' => 'ui-card-nature-moss',
        'sand' => 'ui-card-nature-sand',
        'water' => 'ui-card-nature-water',
    ];
    $cardClass = $isNature
        ? 'ui-card-nature '.($naturePalettes[$palette] ?? $naturePalettes['forest'])
        : 'ui-card p-5';
@endphp

<article {{ $attributes->merge(['class' => $cardClass]) }}>
    <div class="flex items-start justify-between gap-3">
        <p class="text-sm font-medium {{ $isNature ? 'text-current/80' : 'text-navy/60' }}">{{ $label }}</p>
        <span @class([
            'inline-flex h-11 w-11 items-center justify-center rounded-2xl',
            $isNature ? 'bg-white/80 text-current shadow-[0_6px_0_rgb(11_31_58_/_0.08)]' : $iconWrap,
        ])>
            <x-icon :name="$icon" class="h-5 w-5" />
        </span>
    </div>
    <p class="mt-3 font-display text-3xl font-bold text-navy" data-count-up>{{ $value }}</p>
    @if ($hint)
        <p class="mt-1 text-sm {{ $isNature ? 'text-navy/60' : 'text-navy/55' }}">{{ $hint }}</p>
    @endif
</article>
