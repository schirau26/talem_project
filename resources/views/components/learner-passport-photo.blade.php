@php
    $frame = $size === 'lg'
        ? 'h-40 w-40'
        : 'h-28 w-28';
    $iconSize = $size === 'lg'
        ? 'h-20 w-20'
        : 'h-14 w-14';
    $ring = $onDark
        ? 'ring-4 ring-white/80 shadow-lg'
        : 'ring-4 ring-white shadow-md';
    $emptyFill = $onDark
        ? 'bg-white/15 text-white/70'
        : 'bg-navy/10 text-navy/35';
@endphp

@if (filled($learner->passport_photo_path))
    <img
        src="{{ route('admin.learners.passport-photo', $learner) }}"
        alt="Profile photo of {{ $learner->full_name }}"
        {{ $attributes->merge(['class' => $frame.' rounded-full object-cover '.$ring]) }}
    >
@else
    <div
        {{ $attributes->merge(['class' => 'flex '.$frame.' items-center justify-center rounded-full '.$emptyFill.' '.$ring]) }}
        role="img"
        aria-label="No profile photo uploaded"
    >
        <x-icon name="user" class="{{ $iconSize }}" />
    </div>
@endif
