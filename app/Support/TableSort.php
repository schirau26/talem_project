<?php

namespace App\Support;

use Illuminate\Http\Request;

class TableSort
{
    /**
     * Read a safe sort column and direction from the request.
     *
     * Unknown columns fall back to the table default so a request cannot
     * choose an unexpected field.
     *
     * @param  list<string>  $allowedColumns
     * @return array{sort: string, direction: 'asc'|'desc'}
     */
    public static function fromRequest(
        Request $request,
        array $allowedColumns,
        string $defaultSort,
        string $defaultDirection = 'asc',
    ): array {
        $requestedSort = $request->string('sort')->toString();
        $defaultDirection = $defaultDirection === 'desc' ? 'desc' : 'asc';

        if (! in_array($requestedSort, $allowedColumns, true)) {
            return [
                'sort' => $defaultSort,
                'direction' => $defaultDirection,
            ];
        }

        return [
            'sort' => $requestedSort,
            'direction' => $request->string('direction')->toString() === 'desc' ? 'desc' : 'asc',
        ];
    }
}
