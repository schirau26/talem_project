<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case Recorded = 'recorded';
    case Reversed = 'reversed';

    public function getLabel(): string
    {
        return match ($this) {
            self::Recorded => 'Recorded',
            self::Reversed => 'Reversed',
        };
    }

    public function badgeTone(): string
    {
        return match ($this) {
            self::Recorded => 'green',
            self::Reversed => 'red',
        };
    }
}
