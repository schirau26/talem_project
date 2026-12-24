@props([
    'title',
    'subtitle' => null,
    'image' => null,
    'icon' => 'home',
    'section' => null,
])

<section {{ $attributes->merge(['class' => 'hero-fade relative mb-6 overflow-hidden rounded-2xl border border-line bg-navy text-white shadow-sm']) }}>
    <img
        src="{{ asset($image ?? 'images/heroes/dashboard.jpg') }}"
        alt=""
        class="absolute inset-0 h-full w-full object-cover opacity-70"
    >
    <div class="absolute inset-0 bg-gradient-to-r from-navy/90 via-navy/55 to-navy/20"></div>
    <div class="relative flex flex-col gap-4 px-5 py-6 sm:flex-row sm:items-end sm:justify-between lg:px-8">
        <div class="max-w-3xl">
            @if ($section)
                <p class="mb-2 inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-xs font-semibold uppercase tracking-[0.16em] text-white/80">
                    <x-icon :name="$icon" class="h-4 w-4" />
                    {{ $section }}
                </p>
            @endif
            <h1 class="font-display text-3xl font-bold">{{ $title }}</h1>
            @if ($subtitle)
                <p class="mt-2 max-w-2xl text-sm text-white/80">{{ $subtitle }}</p>
            @endif
        </div>
        @isset($actions)
            <div class="flex flex-wrap gap-3">
                {{ $actions }}
            </div>
        @endisset
    </div>
</section>
