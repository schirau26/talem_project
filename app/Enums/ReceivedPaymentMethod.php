<?php

namespace App\Enums;

enum ReceivedPaymentMethod: string
{
    case Cash = 'cash';
    case Eft = 'eft';
    case Card = 'card';

    public function getLabel(): string
    {
        return match ($this) {
            self::Cash => 'Cash',
            self::Eft => 'EFT',
            self::Card => 'Card',
        };
    }

    public function requiresReference(): bool
    {
        return $this !== self::Cash;
    }
}
