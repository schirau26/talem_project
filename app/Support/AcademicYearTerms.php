<?php

namespace App\Support;

use App\Models\AcademicYear;
use Carbon\CarbonImmutable;

class AcademicYearTerms
{
    /**
     * Split an academic year into three contiguous term periods.
     *
     * @return list<array{number: int, starts_on: CarbonImmutable, ends_on: CarbonImmutable}>
     */
    public static function for(AcademicYear $academicYear): array
    {
        $startsOn = $academicYear->starts_on
            ? CarbonImmutable::parse($academicYear->starts_on)->startOfDay()
            : CarbonImmutable::create((int) $academicYear->name, 1, 1);
        $endsOn = $academicYear->ends_on
            ? CarbonImmutable::parse($academicYear->ends_on)->startOfDay()
            : CarbonImmutable::create((int) $academicYear->name, 12, 31);

        if ($endsOn->lt($startsOn)) {
            $endsOn = $startsOn;
        }

        $totalDays = $startsOn->diffInDays($endsOn) + 1;
        $baseLength = intdiv($totalDays, 3);
        $remainder = $totalDays % 3;
        $cursor = $startsOn;
        $terms = [];

        for ($number = 1; $number <= 3; $number++) {
            $length = $baseLength + ($number <= $remainder ? 1 : 0);
            $termEnd = $number === 3 ? $endsOn : $cursor->addDays(max($length, 1) - 1);

            if ($termEnd->gt($endsOn)) {
                $termEnd = $endsOn;
            }

            $terms[] = [
                'number' => $number,
                'starts_on' => $cursor,
                'ends_on' => $termEnd,
            ];

            $cursor = $termEnd->addDay();
        }

        return $terms;
    }
}
