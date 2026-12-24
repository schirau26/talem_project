<?php

namespace App\Enums;

enum LearnerEnrolmentItemStatus: string
{
    case Outstanding = 'outstanding';
    case Paid = 'paid';
    case Received = 'received';

    public function getLabel(): string
    {
        return match ($this) {
            self::Outstanding => 'Outstanding',
            self::Paid => 'Paid',
            self::Received => 'Received',
        };
    }

    public function isComplete(): bool
    {
        return $this !== self::Outstanding;
    }

    public function badgeTone(): string
    {
        return match ($this) {
            self::Outstanding => 'amber',
            self::Paid => 'navy',
            self::Received => 'green',
        };
    }
}
