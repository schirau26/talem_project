@props([
    'routeName',
    'column',
    'label',
    'sort',
    'direction',
    'routeParameters' => [],
])

@php
    $nextDirection = $sort === $column && $direction === 'asc' ? 'desc' : 'asc';
    $sortUrl = route($routeName, array_merge(
        $routeParameters,
        request()->except(['page', 'sort', 'direction']),
        [
            'sort' => $column,
            'direction' => $nextDirection,
        ],
    ));
@endphp

<th {{ $attributes->merge(['class' => 'px-4 py-3 font-medium']) }}>
    <a href="{{ $sortUrl }}" class="inline-flex items-center gap-1 text-white hover:text-white/80">
        <span>{{ $label }}</span>
        @if ($sort === $column)
            <span aria-hidden="true">{{ $direction === 'asc' ? '▲' : '▼' }}</span>
            <span class="sr-only">Sorted {{ $direction === 'asc' ? 'ascending' : 'descending' }}</span>
        @endif
    </a>
</th>
