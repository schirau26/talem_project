@props([
    'tone' => 'success',
])

@php
    $tones = [
        'success' => 'border-emerald-200 bg-emerald-50 text-emerald-800',
        'error' => 'border-brand-red/20 bg-brand-red/10 text-brand-red-dark',
    ];
@endphp

<div {{ $attributes->merge(['class' => 'mb-4 rounded-xl border px-4 py-3 text-sm '.($tones[$tone] ?? $tones['success'])]) }}>
    {{ $slot }}
</div>
