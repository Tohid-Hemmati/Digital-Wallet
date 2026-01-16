<?php

namespace App\Services\Fraud\Pipes;

use App\Events\SuspiciousActivityDetected;
use App\Models\User;
use Carbon\Carbon;

class SameIpDifferentAccountPipe implements FraudDetectionPipeInterface
{
    private const TIME_WINDOW_HOURS = 1;
    private const MIN_ACCOUNTS = 3;

    public function handle(array $data, \Closure $next): array
    {
        $ipAddress = $data['ip_address'] ?? request()->ip();
        $userId = $data['user_id'] ?? null;

        if (!$ipAddress || !$userId) {
            return $next($data);
        }

        $distinctUsers = User::where('last_login_ip', $ipAddress)
            ->distinct('id')
            ->count('id');

        if ($distinctUsers >= self::MIN_ACCOUNTS) {
            event(new SuspiciousActivityDetected(
                $data['transaction'] ?? null,
                'same_ip_different_account',
                [
                    'ip_address' => $ipAddress,
                    'distinct_users' => $distinctUsers,
                ]
            ));
            $data['fraud_flagged'] = true;
            $data['fraud_reason'] = 'same_ip_different_account';
        }

        return $next($data);
    }
}
