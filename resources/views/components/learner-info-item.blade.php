@props([
    'icon' => 'user',
    'label',
])

<div {{ $attributes->merge(['class' => 'rounded-xl bg-navy/[0.03] px-4 py-3']) }}>
    <dt class="flex items-center gap-2 text-sm font-medium tracking-wide text-navy/55">
        <x-icon :name="$icon" class="h-4 w-4 text-navy/40" />
        <span>{{ $label }}</span>
    </dt>
    <dd class="mt-1.5 pl-6 text-lg font-semibold text-navy">{{ $slot }}</dd>
</div>
