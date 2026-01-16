<?php

namespace App\Repositories\Contracts;

use App\Models\Transfer;
use Carbon\Carbon;

interface TransferRepositoryInterface
{
    public function find(string $id): ?Transfer;
    public function create(array $data): Transfer;
    public function update(Transfer $transfer, array $data): Transfer;
    public function countUniqueRecipientsInTimeRange(
        string $userId,
        Carbon $startTime,
        Carbon $endTime
    ): int;
    public function getDailyTotalByUser(string $userId, Carbon $date): float;
    public function getTransfersByUserInTimeRange(
        string $userId,
        Carbon $startTime,
        Carbon $endTime
    ): \Illuminate\Database\Eloquent\Collection;
}
