<?php

namespace App\Enums;

enum CurrencyEnum: string
{
    case TRY = 'TRY';
    case USD = 'USD';
    case EUR = 'EUR';

    public function label(): string
    {
        return match($this) {
            self::TRY => 'Turkish Lira',
            self::USD => 'US Dollar',
            self::EUR => 'Euro',
        };
    }
}
