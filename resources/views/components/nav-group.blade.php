@props([
    'group',
    'open' => false,
])

<div class="rounded-2xl bg-white/5" data-nav-group>
    <button
        type="button"
        class="flex w-full items-center justify-between gap-3 rounded-2xl px-3 py-2.5 text-left text-sm font-semibold text-white transition duration-200 hover:bg-white/10"
        data-nav-toggle
        aria-expanded="{{ $open ? 'true' : 'false' }}"
    >
        <span class="flex items-center gap-3">
            <x-icon :name="$group['icon']" class="h-5 w-5 text-white/80" />
            {{ $group['label'] }}
        </span>
        <x-icon name="chevron" class="h-4 w-4 text-white/70 transition duration-200 {{ $open ? 'rotate-180' : '' }}" data-nav-chevron />
    </button>
    <div class="{{ $open ? '' : 'hidden' }} flex flex-col gap-1 px-2 pb-2" data-nav-panel>
        @foreach ($group['items'] as $item)
            @php
                $active = \App\Support\AdminNavigation::matches($item['match']);
            @endphp
            <a
                href="{{ route($item['route']) }}"
                class="nav-link {{ $active ? 'nav-link-active border-l-2 border-brand-red' : 'border-l-2 border-transparent' }}"
            >
                <x-icon :name="$item['icon']" class="h-4 w-4" />
                {{ $item['label'] }}
            </a>
        @endforeach
    </div>
</div>
