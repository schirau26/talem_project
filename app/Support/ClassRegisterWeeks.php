<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

class ClassRegisterWeeks
{
    /**
     * Next Monday in Africa/Windhoek. If today is Monday, today is used.
     */
    public static function nextMonday(?CarbonInterface $today = null): Carbon
    {
        $date = Carbon::parse($today ?? now(), 'Africa/Windhoek')->timezone('Africa/Windhoek')->startOfDay();

        if ($date->isMonday()) {
            return $date;
        }

        return $date->next(CarbonInterface::MONDAY)->startOfDay();
    }

    /**
     * Week-ending Fridays for the chosen Monday and week count.
     *
     * @return list<Carbon>
     */
    public static function fridays(CarbonInterface $monday, int $weeks): array
    {
        $friday = Carbon::parse($monday)->timezone('Africa/Windhoek')->startOfDay()->addDays(4);
        $dates = [];

        for ($week = 0; $week < $weeks; $week++) {
            $dates[] = $friday->copy();
            $friday->addWeek();
        }

        return $dates;
    }
}
