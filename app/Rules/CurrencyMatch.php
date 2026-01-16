<?php

namespace App\Rules;

use App\Models\Wallet;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class CurrencyMatch implements ValidationRule
{
    public function __construct(
        private string $fromWalletId,
        private string $toWalletId
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $fromWallet = Wallet::find($this->fromWalletId);
        $toWallet = Wallet::find($this->toWalletId);

        if (!$fromWallet || !$toWallet) {
            return;
        }

        if ($fromWallet->currency !== $toWallet->currency) {
            $fail("Currency mismatch. Source wallet: {$fromWallet->currency->value}, Destination wallet: {$toWallet->currency->value}.");
            return;
        }

        $requestedCurrency = request()->input('currency');
        if ($requestedCurrency && $fromWallet->currency->value !== $requestedCurrency) {
            $fail("Currency does not match wallet currency.");
        }
    }
}
