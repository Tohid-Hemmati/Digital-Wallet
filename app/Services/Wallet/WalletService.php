<?php

namespace App\Services\Wallet;

use App\Repositories\Contracts\WalletRepositoryInterface;
use App\Enums\CurrencyEnum;
use App\Enums\WalletStatusEnum;

class WalletService
{
    public function __construct(
        private WalletRepositoryInterface $walletRepository
    ) {}

    public function createWallet(string $userId, CurrencyEnum $currency): \App\Models\Wallet
    {
        $existingWallet = $this->walletRepository->findByUserAndCurrency($userId, $currency);
        if ($existingWallet) {
            throw new \Exception('Wallet already exists for this currency');
        }

        return $this->walletRepository->create([
            'user_id' => $userId,
            'currency' => $currency,
            'balance' => 0,
            'status' => WalletStatusEnum::ACTIVE,
        ]);
    }

    public function getUserWallets(string $userId): \Illuminate\Database\Eloquent\Collection
    {
        return $this->walletRepository->getUserWallets($userId);
    }

    public function getWallet(string $walletId): ?\App\Models\Wallet
    {
        return $this->walletRepository->find($walletId);
    }

    public function create(array $data, string $userId): \App\Models\Wallet
    {
        $currency = CurrencyEnum::from($data['currency']);
        return $this->createWallet($userId, $currency);
    }
}
