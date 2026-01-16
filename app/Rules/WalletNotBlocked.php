<?php

namespace App\Rules;

use App\Models\Wallet;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class WalletNotBlocked implements ValidationRule
{
    public function __construct(private ?string $walletId = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $walletId = $this->walletId ?? $value;
        
        if (empty($walletId)) {
            return;
        }

        $wallet = Wallet::find($walletId);

        if (!$wallet) {
            return;
        }

        if ($wallet->isBlocked()) {
            $reason = $wallet->block_reason ?? 'No reason provided';
            $fail("Wallet is blocked. Reason: {$reason}.");
        }
    }
}
