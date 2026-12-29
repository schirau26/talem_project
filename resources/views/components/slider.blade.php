@props([
    'slides' => [],
])

<div {{ $attributes->merge(['class' => 'relative overflow-hidden rounded-2xl border border-line bg-navy text-white shadow-sm']) }} data-slider>
    <div class="slide-track" data-slider-track>
        @foreach ($slides as $slide)
            <article class="relative min-w-full">
                <img src="{{ asset($slide['image']) }}" alt="" class="h-56 w-full object-cover sm:h-72 {{ $slide['position'] ?? 'object-center' }}">
                <div class="absolute inset-0 bg-gradient-to-r from-navy via-navy/70 to-transparent"></div>
                <div class="absolute inset-0 flex flex-col justify-end p-6 sm:p-8">
                    <p class="text-xs font-semibold uppercase tracking-[0.18em] text-white/70">{{ $slide['eyebrow'] ?? 'Talem Junior School' }}</p>
                    <h2 class="mt-2 max-w-xl font-display text-2xl font-bold sm:text-3xl">{{ $slide['title'] }}</h2>
                    @if (! empty($slide['text']))
                        <p class="mt-2 max-w-xl text-sm text-white/80">{{ $slide['text'] }}</p>
                    @endif
                </div>
            </article>
        @endforeach
    </div>
    @if (count($slides) > 1)
        <div class="absolute bottom-4 right-4 flex gap-2">
            <button type="button" class="rounded-full bg-white/15 p-2 text-white transition hover:bg-white/30" data-slider-prev aria-label="Previous slide">
                <x-icon name="arrow-left" class="h-4 w-4" />
            </button>
            <button type="button" class="rounded-full bg-white/15 p-2 text-white transition hover:bg-white/30" data-slider-next aria-label="Next slide">
                <x-icon name="arrow-right" class="h-4 w-4" />
            </button>
        </div>
    @endif
</div>
