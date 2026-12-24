<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case FullTerm = 'full_term';
    case Monthly = 'monthly';

    public function getLabel(): string
    {
        return match ($this) {
            self::FullTerm => 'Full payment per term',
            self::Monthly => 'Monthly instalments',
        };
    }

    /**
     * Default 2027 amounts from the financial agreement form.
     */
    public function defaultAmount(): string
    {
        return match ($this) {
            self::FullTerm => '2000.00',
            self::Monthly => '500.00',
        };
    }
}
