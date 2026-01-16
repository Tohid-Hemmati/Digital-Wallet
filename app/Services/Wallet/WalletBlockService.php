<?php

namespace App\Services\Wallet;

use App\Repositories\Contracts\WalletRepositoryInterface;
use App\Models\Wallet;
use App\Models\WalletBlock;
use App\Events\WalletBlocked;
use App\Events\WalletUnblocked;
use App\Enums\WalletStatusEnum;
use Illuminate\Support\Facades\DB;

class WalletBlockService
{
    public function __construct(
        private WalletRepositoryInterface $walletRepository
    ) {}

    public function block(Wallet $wallet, string $reason, string $blockedBy): Wallet
    {
        return DB::transaction(function () use ($wallet, $reason, $blockedBy) {
            $wallet = $this->walletRepository->update($wallet, [
                'status' => WalletStatusEnum::BLOCKED,
                'block_reason' => $reason,
            ]);

            WalletBlock::create([
                'wallet_id' => $wallet->id,
                'blocked_by' => $blockedBy,
                'action' => 'block',
                'reason' => $reason,
            ]);

            event(new WalletBlocked($wallet, $reason));

            return $wallet;
        });
    }

    public function unblock(Wallet $wallet, string $reason, string $unblockedBy): Wallet
    {
        return DB::transaction(function () use ($wallet, $reason, $unblockedBy) {
            $wallet = $this->walletRepository->update($wallet, [
                'status' => WalletStatusEnum::ACTIVE,
                'block_reason' => null,
            ]);

            WalletBlock::create([
                'wallet_id' => $wallet->id,
                'blocked_by' => $unblockedBy,
                'action' => 'unblock',
                'reason' => $reason,
            ]);

            event(new WalletUnblocked($wallet, $reason));

            return $wallet;
        });
    }
}
