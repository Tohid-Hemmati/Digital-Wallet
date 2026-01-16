<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Transaction\DepositRequest;
use App\Http\Requests\Transaction\WithdrawalRequest;
use App\Http\Requests\Transaction\TransferRequest;
use App\Http\Requests\Transaction\RefundRequest;
use App\Http\Resources\TransactionResource;
use App\Services\Transaction\DepositService;
use App\Services\Transaction\WithdrawalService;
use App\Services\Transaction\TransferService;
use App\Services\Transaction\RefundService;
use App\Repositories\Contracts\TransactionRepositoryInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Enums\CurrencyEnum;

class TransactionController extends BaseApiController
{
    public function __construct(
        private DepositService $depositService,
        private WithdrawalService $withdrawalService,
        private TransferService $transferService,
        private RefundService $refundService,
        private TransactionRepositoryInterface $transactionRepository
    ) {}

    public function deposit(DepositRequest $request): JsonResponse
    {
        try {
            $validated = $request->validated();
            $data = array_merge($validated, [
                'currency' => CurrencyEnum::from($validated['currency']),
            ]);

            $result = $this->depositService->execute($data);

            return $this->successResponse(
                new TransactionResource($result['transaction']),
                'Deposit completed successfully',
                201
            );
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 'DEPOSIT_FAILED', 400);
        }
    }

    public function withdraw(WithdrawalRequest $request): JsonResponse
    {
        try {
            $validated = $request->validated();
            $data = array_merge($validated, [
                'currency' => CurrencyEnum::from($validated['currency']),
            ]);

            $result = $this->withdrawalService->execute($data);

            return $this->successResponse(
                new TransactionResource($result['transaction']),
                'Withdrawal completed successfully',
                201
            );
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 'WITHDRAWAL_FAILED', 400);
        }
    }

    public function transfer(TransferRequest $request): JsonResponse
    {
        try {
            $validated = $request->validated();
            $data = array_merge($validated, [
                'currency' => CurrencyEnum::from($validated['currency']),
            ]);

            $result = $this->transferService->execute($data);

            $statusCode = isset($result['message']) && str_contains($result['message'], 'flagged') 
                ? 202 
                : 201;

            return $this->successResponse([
                'transaction' => new TransactionResource($result['transaction']),
                'transfer' => $result['transfer'] ?? null,
                'message' => $result['message'] ?? 'Transfer completed successfully',
            ], $result['message'] ?? 'Transfer completed successfully', $statusCode);
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 'TRANSFER_FAILED', 400);
        }
    }

    public function refund(string $id, RefundRequest $request): JsonResponse
    {
        try {
            $transaction = $this->transactionRepository->find($id);
            if ($transaction) {
                $this->authorize('refund', $transaction);
            }

            $result = $this->refundService->execute($id, $request->validated());

            return $this->successResponse([
                'refund_transaction' => new TransactionResource($result['refund_transaction']),
                'original_transaction' => new TransactionResource($result['original_transaction']),
            ], 'Refund processed successfully', 201);
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 'REFUND_FAILED', 400);
        }
    }

    public function show(string $id, Request $request): JsonResponse
    {
        $transaction = $this->transactionRepository->find($id);

        if (!$transaction) {
            return $this->errorResponse('Transaction not found', 'TRANSACTION_NOT_FOUND', 404);
        }

        $this->authorize('view', $transaction);

        return $this->successResponse(
            new TransactionResource($transaction),
            'Transaction retrieved successfully'
        );
    }
}
