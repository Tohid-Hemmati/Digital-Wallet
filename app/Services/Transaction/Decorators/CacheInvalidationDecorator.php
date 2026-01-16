<?php

namespace App\Services\Transaction\Decorators;

use Illuminate\Support\Facades\Cache;

class CacheInvalidationDecorator extends BaseTransactionDecorator
{
    public function execute(array $data): array
    {
        $result = parent::execute($data);

        if (isset($data['from_wallet_id'])) {
            Cache::forget("wallet_balance_{$data['from_wallet_id']}");
        }
        if (isset($data['to_wallet_id'])) {
            Cache::forget("wallet_balance_{$data['to_wallet_id']}");
        }

        if (isset($result['transaction']) && $result['transaction']->wallet) {
            $userId = $result['transaction']->wallet->user_id;
            Cache::forget("user_statistics_{$userId}");
        }

        return $result;
    }
}
