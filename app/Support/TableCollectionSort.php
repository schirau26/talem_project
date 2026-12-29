<?php

namespace App\Support;

use Illuminate\Support\Collection;

class TableCollectionSort
{
    /**
     * Sort rows by one comparable value.
     *
     * Natural, case-insensitive order keeps names, dates, and money strings
     * in a readable sequence.
     *
     * @template TKey of array-key
     * @template TValue
     *
     * @param  Collection<TKey, TValue>  $items
     * @param  callable(TValue): mixed  $value
     * @return Collection<int, TValue>
     */
    public static function by(Collection $items, string $direction, callable $value): Collection
    {
        $sorted = $direction === 'desc'
            ? $items->sortByDesc($value, SORT_NATURAL | SORT_FLAG_CASE)
            : $items->sortBy($value, SORT_NATURAL | SORT_FLAG_CASE);

        return $sorted->values();
    }
}
