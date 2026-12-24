<?php

namespace App\Enums;

enum EnrolmentItemKind: string
{
    case Paid = 'paid';
    case Received = 'received';

    public function getLabel(): string
    {
        return match ($this) {
            self::Paid => 'Paid',
            self::Received => 'Received',
        };
    }

    public function completedStatus(): LearnerEnrolmentItemStatus
    {
        return match ($this) {
            self::Paid => LearnerEnrolmentItemStatus::Paid,
            self::Received => LearnerEnrolmentItemStatus::Received,
        };
    }
}
