<?php

namespace App\Enums;

enum ApplicationStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case Accepted = 'accepted';
    case Rejected = 'rejected';
    case Enrolled = 'enrolled';

    public function getLabel(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Submitted => 'Submitted',
            self::Accepted => 'Accepted',
            self::Rejected => 'Rejected',
            self::Enrolled => 'Enrolled',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Draft => 'gray',
            self::Submitted => 'info',
            self::Accepted => 'success',
            self::Rejected => 'danger',
            self::Enrolled => 'warning',
        };
    }

    public function badgeTone(): string
    {
        return match ($this) {
            self::Draft => 'slate',
            self::Submitted => 'navy',
            self::Accepted => 'green',
            self::Rejected => 'red',
            self::Enrolled => 'amber',
        };
    }
}
