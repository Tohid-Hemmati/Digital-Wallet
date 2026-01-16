<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class MaxTransactionAmount implements ValidationRule
{
    private const MAX_AMOUNT = 10000.00;

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $amount = (float) $value;

        if ($amount > self::MAX_AMOUNT) {
            $fail("Maximum single transaction amount is " . self::MAX_AMOUNT . " TRY.");
        }
    }
}
