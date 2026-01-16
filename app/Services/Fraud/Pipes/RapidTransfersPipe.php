<?php

namespace App\Services\Fraud\Pipes;

use App\Events\SuspiciousActivityDetected;
use App\Repositories\Contracts\TransferRepositoryInterface;
use Carbon\Carbon;

class RapidTransfersPipe implements FraudDetectionPipeInterface
{
    public function __construct(
        private TransferRepositoryInterface $transferRepository
    ) {}

    public function handle(array $data, \Closure $next): array
    {
        $userId = $data['user_id'] ?? null;
        
        if (!$userId) {
            return $next($data);
        }

        $oneHourAgo = now()->subHour();
        
        $uniqueRecipients = $this->transferRepository->countUniqueRecipientsInTimeRange(
            $userId,
            $oneHourAgo,
            now()
        );

        if ($uniqueRecipients >= 5) {
            event(new SuspiciousActivityDetected(
                $data['transaction'] ?? null,
                'rapid_transfers',
                ['unique_recipients' => $uniqueRecipients]
            ));
            $data['fraud_flagged'] = true;
            $data['fraud_reason'] = 'rapid_transfers';
        }

        return $next($data);
    }
}
