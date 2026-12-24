@props([
    'tone' => 'navy',
])

@php
    $tones = [
        'navy' => 'bg-navy/10 text-navy',
        'red' => 'bg-brand-red/10 text-brand-red',
        'green' => 'bg-emerald-50 text-emerald-800',
        'amber' => 'bg-amber-50 text-amber-800',
        'slate' => 'bg-slate-100 text-slate-700',
    ];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold '.($tones[$tone] ?? $tones['navy'])]) }}>
    {{ $slot }}
</span>
