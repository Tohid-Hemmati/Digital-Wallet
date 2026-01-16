<?php

namespace App\Services\Fraud;

use Illuminate\Support\Facades\Pipeline;
use App\Services\Fraud\Pipes\RapidTransfersPipe;
use App\Services\Fraud\Pipes\DailyLimitWarningPipe;
use App\Services\Fraud\Pipes\NightTransactionPipe;
use App\Services\Fraud\Pipes\NewAccountLargeTransactionPipe;
use App\Services\Fraud\Pipes\SameIpDifferentAccountPipe;

class FraudDetectionService
{
    public function check(array $data): array
    {
        $result = Pipeline::send($data)
            ->through([
                RapidTransfersPipe::class,
                DailyLimitWarningPipe::class,
                NightTransactionPipe::class,
                NewAccountLargeTransactionPipe::class,
                SameIpDifferentAccountPipe::class,
            ])
            ->thenReturn();

        return [
            'flagged' => $result['fraud_flagged'] ?? false,
            'reason' => $result['fraud_reason'] ?? null,
            'data' => $result,
        ];
    }
}
