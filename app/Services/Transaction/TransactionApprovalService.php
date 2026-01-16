<?php

namespace App\Services\Transaction;

use App\Models\Transaction;
use App\Repositories\Contracts\TransactionRepositoryInterface;
use App\Repositories\Contracts\WalletRepositoryInterface;
use App\Enums\TransactionStatusEnum;
use Illuminate\Support\Facades\DB;

class TransactionApprovalService
{
    public function __construct(
        private TransactionRepositoryInterface $transactionRepository,
        private WalletRepositoryInterface $walletRepository
    ) {}

    public function approve(Transaction $transaction, string $reviewerId): Transaction
    {
        return DB::transaction(function () use ($transaction, $reviewerId) {
            if ($transaction->status !== TransactionStatusEnum::PENDING_REVIEW) {
                throw new \Exception('Transaction is not pending review');
            }

            if ($transaction->transaction_type->value === 'transfer') {
                $transfer = $transaction->transfer;
                if ($transfer) {
                    $fromWallet = $this->walletRepository->find($transfer->from_wallet_id);
                    $toWallet = $this->walletRepository->find($transfer->to_wallet_id);
                    $totalRequired = $transaction->amount + $transaction->fee;

                    $this->walletRepository->updateBalance($fromWallet, -$totalRequired);
                    $this->walletRepository->updateBalance($toWallet, $transaction->amount);
                    $transfer->update(['status' => 'completed']);
                }
            }

            $transaction->update([
                'status' => TransactionStatusEnum::COMPLETED,
                'reviewed_by' => $reviewerId,
                'reviewed_at' => now(),
            ]);

            return $transaction->fresh();
        });
    }

    public function reject(Transaction $transaction, string $reviewerId, ?string $reason = null): Transaction
    {
        return DB::transaction(function () use ($transaction, $reviewerId, $reason) {
            if ($transaction->status !== TransactionStatusEnum::PENDING_REVIEW) {
                throw new \Exception('Transaction is not pending review');
            }

            $metadata = $transaction->metadata ?? [];
            if ($reason) {
                $metadata['rejection_reason'] = $reason;
            }

            $transaction->update([
                'status' => TransactionStatusEnum::FAILED,
                'reviewed_by' => $reviewerId,
                'reviewed_at' => now(),
                'metadata' => $metadata,
            ]);

            return $transaction->fresh();
        });
    }
}
