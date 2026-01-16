<?php

namespace App\Rules;

use App\Models\Wallet;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class WalletCurrencyMatch implements ValidationRule
{
    public function __construct(
        private string $walletId
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $wallet = Wallet::find($this->walletId);

        if (!$wallet) {
            return;
        }

        $requestedCurrency = $value;
        if ($requestedCurrency && $wallet->currency->value !== $requestedCurrency) {
            $fail("Currency does not match wallet currency. Wallet currency: {$wallet->currency->value}.");
        }
    }
}
