<?php

namespace App\Services\Transaction;

use App\Repositories\Contracts\WalletRepositoryInterface;
use App\Repositories\Contracts\TransactionRepositoryInterface;
use App\Events\TransactionCreated;
use App\Events\TransactionCompleted;
use App\Enums\TransactionTypeEnum;
use App\Enums\TransactionStatusEnum;
use Illuminate\Support\Facades\DB;

class DepositService
{
    public function __construct(
        private WalletRepositoryInterface $walletRepository,
        private TransactionRepositoryInterface $transactionRepository
    ) {}

    public function execute(array $data): array
    {
        return DB::transaction(function () use ($data) {
            $wallet = $this->walletRepository->find($data['wallet_id']);

            if (!$wallet) {
                throw new \Exception('Wallet not found');
            }

            if ($wallet->currency !== $data['currency']) {
                throw new \Exception('Currency mismatch. Wallet currency: ' . $wallet->currency->value);
            }

            $user = request()->user();
            if ($user && $wallet->user_id !== $user->id) {
                throw new \Exception('Unauthorized: You can only deposit to your own wallet');
            }

            $transaction = $this->transactionRepository->create([
                'wallet_id' => $wallet->id,
                'transaction_type' => TransactionTypeEnum::DEPOSIT,
                'amount' => $data['amount'],
                'fee' => 0.00,
                'currency' => $data['currency'],
                'status' => TransactionStatusEnum::PENDING,
                'description' => $data['description'] ?? null,
                'metadata' => array_filter([
                    'ip' => request()->ip() ?? null,
                    'user_agent' => request()->userAgent() ?? null,
                ]),
            ]);

            $this->walletRepository->updateBalance($wallet, $data['amount']);

            // Update transaction status
            $transaction->update(['status' => TransactionStatusEnum::COMPLETED]);

            event(new TransactionCompleted($transaction));

            return [
                'transaction' => $transaction,
            ];
        });
    }
}
