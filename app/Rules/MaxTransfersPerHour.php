<?php

namespace App\Rules;

use App\Models\Wallet;
use Illuminate\Support\Facades\Redis;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class MaxTransfersPerHour implements ValidationRule
{
    private const MAX_TRANSFERS = 3;

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $fromWallet = Wallet::find(request()->input('from_wallet_id'));
        $toWallet = Wallet::find(request()->input('to_wallet_id'));
        
        if (!$fromWallet || !$toWallet) {
            return;
        }

        $userId = $fromWallet->user_id;
        $recipientId = $toWallet->user_id;
        $oneHourAgo = now()->subHour()->timestamp;
        $now = now()->timestamp;

        $key = "user:{$userId}:transfers:hourly:{$recipientId}";
        $count = (int) Redis::zcount($key, $oneHourAgo, $now);

        if ($count >= self::MAX_TRANSFERS) {
            $fail("Maximum 3 transfers to the same user per hour allowed.");
        }
    }
}
