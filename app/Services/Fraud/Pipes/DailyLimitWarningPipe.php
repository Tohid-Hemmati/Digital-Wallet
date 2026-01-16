<?php

namespace App\Services\Fraud\Pipes;

use App\Events\DailyLimitWarningTriggered;
use App\Repositories\Contracts\TransferRepositoryInterface;
use Carbon\Carbon;

class DailyLimitWarningPipe implements FraudDetectionPipeInterface
{
    private const DAILY_LIMIT = 50000.00;

    public function __construct(
        private TransferRepositoryInterface $transferRepository
    ) {}

    public function handle(array $data, \Closure $next): array
    {
        $userId = $data['user_id'] ?? null;
        
        if (!$userId) {
            return $next($data);
        }

        $today = Carbon::today();
        $dailyTotal = $this->transferRepository->getDailyTotalByUser($userId, $today);
        $currentAmount = $data['amount'] ?? 0;
        $projectedTotal = $dailyTotal + $currentAmount;

        if ($projectedTotal >= self::DAILY_LIMIT) {
            event(new DailyLimitWarningTriggered(
                $userId,
                $projectedTotal,
                self::DAILY_LIMIT
            ));
            
            if ($projectedTotal > self::DAILY_LIMIT * 1.1) {
                $data['fraud_flagged'] = true;
                $data['fraud_reason'] = 'daily_limit_warning';
            }
        }

        return $next($data);
    }
}
