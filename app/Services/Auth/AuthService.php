<?php

namespace App\Services\Auth;

use App\Models\User;
use App\Repositories\Contracts\WalletRepositoryInterface;
use App\Enums\CurrencyEnum;
use App\Enums\WalletStatusEnum;
use App\Enums\UserRoleEnum;

class AuthService
{
    public function __construct(
        private WalletRepositoryInterface $walletRepository
    ) {}

    public function register(array $data): User
    {
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'role' => UserRoleEnum::USER,
        ]);

        foreach (CurrencyEnum::cases() as $currency) {
            $this->walletRepository->create([
                'user_id' => $user->id,
                'currency' => $currency,
                'balance' => 0.00,
                'status' => WalletStatusEnum::ACTIVE,
            ]);
        }

        return $user;
    }
}
