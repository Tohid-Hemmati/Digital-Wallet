<?php

namespace App\Rules;

use App\Models\Wallet;
use App\Services\Fee\FeeCalculationService;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class SufficientBalance implements ValidationRule
{
    public function __construct(
        private string $walletId,
        private ?FeeCalculationService $feeService = null
    ) {
        $this->feeService = $feeService ?? app(FeeCalculationService::class);
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $wallet = Wallet::find($this->walletId);
        
        if (!$wallet) {
            $fail('Wallet not found.');
            return;
        }

        $amount = (float) $value;
        $fee = $this->feeService->calculate($amount, $wallet->currency->value);
        $totalRequired = $amount + $fee;

        if (!$wallet->hasSufficientBalance($totalRequired)) {
            $fail("Insufficient balance. Required: {$totalRequired} {$wallet->currency->value}, Available: {$wallet->balance} {$wallet->currency->value}.");
        }
    }
}
