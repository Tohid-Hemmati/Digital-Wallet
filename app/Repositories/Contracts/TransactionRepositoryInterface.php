<?php

namespace App\Repositories\Contracts;

use App\Models\Transaction;
use App\Enums\TransactionTypeEnum;
use App\Enums\TransactionStatusEnum;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface TransactionRepositoryInterface
{
    public function find(string $id): ?Transaction;
    public function create(array $data): Transaction;
    public function update(Transaction $transaction, array $data): Transaction;
    public function findByWalletId(string $walletId, int $perPage = 15): LengthAwarePaginator;
    public function findByUserId(string $userId, int $perPage = 15): LengthAwarePaginator;
    public function findByType(TransactionTypeEnum $type, int $perPage = 15): LengthAwarePaginator;
    public function findByStatus(TransactionStatusEnum $status, int $perPage = 15): LengthAwarePaginator;
    public function findByIdempotencyKey(string $key): ?Transaction;
    public function getDailyTotalByWallet(string $walletId, \Carbon\Carbon $date): float;
    public function getUserSummary(string $userId, string $startDate, string $endDate): array;
    public function getAll(int $perPage = 20, ?string $status = null, ?string $type = null): LengthAwarePaginator;
    public function getPendingReview(): \Illuminate\Database\Eloquent\Collection;
}
