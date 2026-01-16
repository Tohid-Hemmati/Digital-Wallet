<?php

namespace App\Services\Fraud\Pipes;

use App\Events\SuspiciousActivityDetected;
use App\Models\User;
use Carbon\Carbon;

class NewAccountLargeTransactionPipe implements FraudDetectionPipeInterface
{
    private const NEW_ACCOUNT_DAYS = 7;
    private const LARGE_TRANSACTION_THRESHOLD = 20000.00;

    public function handle(array $data, \Closure $next): array
    {
        $userId = $data['user_id'] ?? null;
        $amount = $data['amount'] ?? 0;

        if (!$userId || $amount < self::LARGE_TRANSACTION_THRESHOLD) {
            return $next($data);
        }

        $user = User::find($userId);
        if (!$user) {
            return $next($data);
        }

        $accountAge = $user->created_at->diffInDays(now());
        
        if ($accountAge <= self::NEW_ACCOUNT_DAYS) {
            event(new SuspiciousActivityDetected(
                $data['transaction'] ?? null,
                'new_account_large',
                [
                    'account_age_days' => $accountAge,
                    'amount' => $amount,
                ]
            ));
            $data['fraud_flagged'] = true;
            $data['fraud_reason'] = 'new_account_large';
        }

        return $next($data);
    }
}
