<?php

namespace App\Rules;

use App\Models\Transaction;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ValidIdempotencyKey implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (empty($value)) {
            return;
        }

        if (!preg_match('/^[a-zA-Z0-9\-_]{1,255}$/', $value)) {
            $fail("Invalid idempotency key format.");
            return;
        }

        $existing = Transaction::where('idempotency_key', $value)->first();
        
        if ($existing) {
            return;
        }
    }
}
