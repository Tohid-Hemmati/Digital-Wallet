<?php

namespace App\Services\Fraud\Pipes;

use App\Events\SuspiciousActivityDetected;

class NightTransactionPipe implements FraudDetectionPipeInterface
{
    private const NIGHT_START_HOUR = 22;
    private const NIGHT_END_HOUR = 6;
    private const NIGHT_TRANSACTION_THRESHOLD = 10000.00;

    public function handle(array $data, \Closure $next): array
    {
        $currentHour = (int) now()->format('H');
        $isNightTime = $currentHour >= self::NIGHT_START_HOUR || $currentHour < self::NIGHT_END_HOUR;
        $amount = $data['amount'] ?? 0;

        if ($isNightTime && $amount >= self::NIGHT_TRANSACTION_THRESHOLD) {
            event(new SuspiciousActivityDetected(
                $data['transaction'] ?? null,
                'night_transaction',
                [
                    'hour' => $currentHour,
                    'amount' => $amount,
                ]
            ));
            $data['fraud_flagged'] = true;
            $data['fraud_reason'] = 'night_transaction';
        }

        return $next($data);
    }
}
