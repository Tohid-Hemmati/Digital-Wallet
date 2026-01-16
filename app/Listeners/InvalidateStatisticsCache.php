<?php

namespace App\Listeners;

use App\Events\TransactionCompleted;
use Illuminate\Support\Facades\Cache;

class InvalidateStatisticsCache
{
    public function handle(TransactionCompleted $event): void
    {
        if ($event->transaction->wallet && $event->transaction->wallet->user_id) {
            $userId = $event->transaction->wallet->user_id;
            $walletId = $event->transaction->wallet_id;
            
            Cache::forget("user_statistics_{$userId}");
            Cache::forget("wallet_statistics_{$walletId}");
        }
    }
}
