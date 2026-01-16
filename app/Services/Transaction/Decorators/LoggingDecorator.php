<?php

namespace App\Services\Transaction\Decorators;

use Illuminate\Support\Facades\Log;

class LoggingDecorator extends BaseTransactionDecorator
{
    public function execute(array $data): array
    {
        Log::info('Transfer initiated', [
            'from_wallet' => $data['from_wallet_id'] ?? null,
            'to_wallet' => $data['to_wallet_id'] ?? null,
            'amount' => $data['amount'] ?? null,
        ]);

        $result = parent::execute($data);

        Log::info('Transfer completed', [
            'transaction_id' => $result['transaction']->id ?? null,
        ]);

        return $result;
    }
}
