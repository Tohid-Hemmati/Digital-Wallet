<?php

namespace App\Services\Transaction;

use App\Repositories\Contracts\WalletRepositoryInterface;
use App\Repositories\Contracts\TransactionRepositoryInterface;
use App\Services\Fee\FeeCalculationService;
use App\Events\TransactionCreated;
use App\Events\TransactionCompleted;
use App\Events\TransactionFailed;
use App\Enums\TransactionTypeEnum;
use App\Enums\TransactionStatusEnum;
use Illuminate\Support\Facades\DB;

class WithdrawalService
{
    public function __construct(
        private WalletRepositoryInterface $walletRepository,
        private TransactionRepositoryInterface $transactionRepository,
        private FeeCalculationService $feeService
    ) {}

    public function execute(array $data): array
    {
        return DB::transaction(function () use ($data) {
            $wallet = $this->walletRepository->find($data['wallet_id']);

            if (!$wallet) {
                throw new \Exception('Wallet not found');
            }

            $user = request()->user();
            if ($user && $wallet->user_id !== $user->id) {
                throw new \Exception('Unauthorized: You can only withdraw from your own wallet');
            }

            if ($wallet->isBlocked()) {
                throw new \Exception('Wallet is blocked. Withdrawals not allowed.');
            }

            if ($wallet->currency !== $data['currency']) {
                throw new \Exception('Currency mismatch. Wallet currency: ' . $wallet->currency->value);
            }

            $fee = $this->feeService->calculate($data['amount'], $data['currency']->value);

            $totalRequired = $data['amount'] + $fee;
            if (!$wallet->hasSufficientBalance($totalRequired)) {
                $transaction = $this->transactionRepository->create([
                    'wallet_id' => $wallet->id,
                    'transaction_type' => TransactionTypeEnum::WITHDRAWAL,
                    'amount' => $data['amount'],
                    'fee' => $fee,
                    'currency' => $data['currency'],
                    'status' => TransactionStatusEnum::FAILED,
                    'description' => $data['description'] ?? null,
                ]);

                event(new TransactionFailed($transaction, 'Insufficient balance'));

                throw new \Exception('Insufficient balance');
            }

            $transaction = $this->transactionRepository->create([
                'wallet_id' => $wallet->id,
                'transaction_type' => TransactionTypeEnum::WITHDRAWAL,
                'amount' => $data['amount'],
                'fee' => $fee,
                'currency' => $data['currency'],
                'status' => TransactionStatusEnum::PENDING,
                'description' => $data['description'] ?? null,
                'metadata' => array_filter([
                    'ip' => request()->ip() ?? null,
                    'user_agent' => request()->userAgent() ?? null,
                ]),
            ]);

            $this->walletRepository->updateBalance($wallet, -$totalRequired);

            $transaction->update(['status' => TransactionStatusEnum::COMPLETED]);

            event(new TransactionCompleted($transaction));

            return [
                'transaction' => $transaction,
            ];
        });
    }
}
