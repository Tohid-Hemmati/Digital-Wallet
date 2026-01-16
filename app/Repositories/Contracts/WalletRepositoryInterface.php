<?php

namespace App\Repositories\Contracts;

use App\Models\Wallet;
use App\Enums\CurrencyEnum;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface WalletRepositoryInterface
{
    public function find(string $id): ?Wallet;
    public function findByUserAndCurrency(string $userId, CurrencyEnum $currency): ?Wallet;
    public function create(array $data): Wallet;
    public function update(Wallet $wallet, array $data): Wallet;
    public function updateBalance(Wallet $wallet, float $amount): bool;
    public function getUserWallets(string $userId): Collection;
    public function getStatementWithBalance(
        string $walletId,
        int $perPage = 20,
        ?string $startDate = null,
        ?string $endDate = null
    ): LengthAwarePaginator;
}
