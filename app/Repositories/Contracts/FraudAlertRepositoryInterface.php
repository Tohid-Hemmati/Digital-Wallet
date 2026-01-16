<?php

namespace App\Repositories\Contracts;

use App\Models\FraudAlert;
use App\Enums\FraudRuleTypeEnum;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface FraudAlertRepositoryInterface
{
    public function find(string $id): ?FraudAlert;
    public function create(array $data): FraudAlert;
    public function update(FraudAlert $fraudAlert, array $data): FraudAlert;
    public function findByUserId(string $userId, int $perPage = 15): LengthAwarePaginator;
    public function findByRuleType(FraudRuleTypeEnum $ruleType, int $perPage = 15): LengthAwarePaginator;
    public function getUnresolvedAlerts(int $perPage = 15): LengthAwarePaginator;
    public function getSuspiciousActivityReport(): array;
}
