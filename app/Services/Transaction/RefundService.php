<?php

namespace App\Services\Transaction;

use App\Repositories\Contracts\WalletRepositoryInterface;
use App\Repositories\Contracts\TransactionRepositoryInterface;
use App\Repositories\Contracts\TransferRepositoryInterface;
use App\Events\RefundProcessed;
use App\Enums\TransactionTypeEnum;
use App\Enums\TransactionStatusEnum;
use Illuminate\Support\Facades\DB;

class RefundService
{
    public function __construct(
        private WalletRepositoryInterface $walletRepository,
        private TransactionRepositoryInterface $transactionRepository,
        private TransferRepositoryInterface $transferRepository
    ) {}

    public function execute(string $transactionId, array $data): array
    {
        return DB::transaction(function () use ($transactionId, $data) {
            $originalTransaction = $this->transactionRepository->find($transactionId);

            if (!$originalTransaction || $originalTransaction->transaction_type !== TransactionTypeEnum::TRANSFER) {
                throw new \Exception('Invalid transaction for refund');
            }

            if ($originalTransaction->status !== TransactionStatusEnum::COMPLETED) {
                throw new \Exception('Only completed transactions can be refunded');
            }

            $transfer = $originalTransaction->transfer;
            $fromWallet = $transfer->fromWallet;
            $toWallet = $transfer->toWallet;

            $refundTransaction = $this->transactionRepository->create([
                'wallet_id' => $fromWallet->id,
                'transaction_type' => TransactionTypeEnum::REFUND,
                'amount' => $transfer->amount,
                'fee' => 0.00,
                'currency' => $originalTransaction->currency,
                'status' => TransactionStatusEnum::COMPLETED,
                'related_transaction_id' => $originalTransaction->id,
                'description' => $data['reason'] ?? 'Refund',
                'metadata' => [
                    'ip' => request()->ip(),
                    'user_agent' => request()->userAgent(),
                ],
            ]);

            $this->walletRepository->updateBalance($fromWallet, $transfer->amount + $transfer->fee);
            $this->walletRepository->updateBalance($toWallet, -$transfer->amount);

            $transfer->update(['status' => 'refunded']);

            $originalTransaction->update(['status' => TransactionStatusEnum::FAILED]);

            event(new RefundProcessed($refundTransaction, $originalTransaction));

            return [
                'refund_transaction' => $refundTransaction,
                'original_transaction' => $originalTransaction,
            ];
        });
    }
}
