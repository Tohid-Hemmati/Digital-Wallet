<?php

namespace App\Services\Transaction;

use App\Repositories\Contracts\WalletRepositoryInterface;
use App\Repositories\Contracts\TransactionRepositoryInterface;
use App\Repositories\Contracts\TransferRepositoryInterface;
use App\Services\Fee\FeeCalculationService;
use App\Services\Fraud\FraudDetectionService;
use App\Events\TransactionCompleted;
use App\Events\SuspiciousActivityDetected;
use App\Enums\CurrencyEnum;
use App\Enums\TransactionTypeEnum;
use App\Enums\TransactionStatusEnum;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;

class TransferService
{
    public function __construct(
        private WalletRepositoryInterface $walletRepository,
        private TransactionRepositoryInterface $transactionRepository,
        private TransferRepositoryInterface $transferRepository,
        private FeeCalculationService $feeService,
        private FraudDetectionService $fraudService
    ) {}

    public function execute(array $data): array
    {
        if (isset($data['idempotency_key'])) {
            $existing = $this->transactionRepository->findByIdempotencyKey($data['idempotency_key']);
            if ($existing) {
                return [
                    'transaction' => $existing,
                    'transfer' => $existing->transfer,
                    'message' => 'Duplicate request - returning existing transaction',
                ];
            }
        }

        return DB::transaction(function () use ($data) {
            $fromWallet = $this->walletRepository->find($data['from_wallet_id']);
            $toWallet = $this->walletRepository->find($data['to_wallet_id']);

            if ($fromWallet->isBlocked()) {
                throw new \Exception('Source wallet is blocked');
            }

            $fee = $this->feeService->calculate($data['amount'], $data['currency']->value);

            $totalRequired = $data['amount'] + $fee;
            if (!$fromWallet->hasSufficientBalance($totalRequired)) {
                throw new \Exception('Insufficient balance');
            }

            $fraudData = array_merge($data, [
                'user_id' => $fromWallet->user_id,
                'fee' => $fee,
            ]);
            $fraudCheck = $this->fraudService->check($fraudData);

            $fromTransaction = $this->transactionRepository->create([
                'wallet_id' => $fromWallet->id,
                'transaction_type' => TransactionTypeEnum::TRANSFER,
                'amount' => $data['amount'],
                'fee' => $fee,
                'currency' => $data['currency'],
                'status' => $fraudCheck['flagged'] ? TransactionStatusEnum::PENDING_REVIEW : TransactionStatusEnum::PENDING,
                'description' => $data['description'] ?? null,
                'idempotency_key' => $data['idempotency_key'] ?? null,
                'metadata' => [
                    'ip' => request()->ip(),
                    'user_agent' => request()->userAgent(),
                    'fraud_check' => $fraudCheck,
                ],
            ]);

            if ($fraudCheck['flagged']) {
                event(new SuspiciousActivityDetected($fromTransaction, $fraudCheck['reason'] ?? 'fraud_detected', $fraudCheck['data'] ?? []));
                return [
                    'transaction' => $fromTransaction,
                    'message' => 'Transaction flagged for review',
                ];
            }

            $this->walletRepository->updateBalance($fromWallet, -$totalRequired);
            $this->walletRepository->updateBalance($toWallet, $data['amount']);

            $transfer = $this->transferRepository->create([
                'from_wallet_id' => $fromWallet->id,
                'to_wallet_id' => $toWallet->id,
                'transaction_id' => $fromTransaction->id,
                'amount' => $data['amount'],
                'fee' => $fee,
                'status' => 'completed',
            ]);

            $fromTransaction->update(['status' => TransactionStatusEnum::COMPLETED]);

            $this->updateDailyLimitTracking($fromWallet->user_id, $data['amount'], $fromWallet->currency);

            $this->updateHourlyTransferTracking($fromWallet->user_id, $toWallet->user_id);

            event(new TransactionCompleted($fromTransaction));

            return [
                'transaction' => $fromTransaction,
                'transfer' => $transfer,
            ];
        });
    }

    private function updateDailyLimitTracking(string $userId, float $amount, CurrencyEnum $currency): void
    {
        $conversionService = app(\App\Services\CurrencyConversionService::class);
        $amountInTry = $conversionService->convertToTry($amount, $currency);
        
        $today = now()->format('Y-m-d');
        $key = "user:{$userId}:daily_transfers:{$today}";
        Redis::incrbyfloat($key, $amountInTry);
        Redis::expire($key, 86400); // 24 hours
    }

    private function updateHourlyTransferTracking(string $fromUserId, string $toUserId): void
    {
        $key = "user:{$fromUserId}:transfers:hourly:{$toUserId}";
        $score = now()->timestamp;
        Redis::zadd($key, $score, $toUserId);
        Redis::expire($key, 3600); // 1 hour
    }
}
