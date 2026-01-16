<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\V1\BaseApiController;
use App\Http\Requests\Admin\ApproveTransactionRequest;
use App\Http\Resources\Admin\TransactionDetailResource;
use App\Repositories\Contracts\TransactionRepositoryInterface;
use App\Services\Transaction\TransactionApprovalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TransactionController extends BaseApiController
{
    public function __construct(
        private TransactionRepositoryInterface $transactionRepository,
        private TransactionApprovalService $approvalService
    ) {
        $this->middleware(function ($request, $next) {
            if (!$request->user()->isAdmin()) {
                abort(403, 'Unauthorized');
            }
            return $next($request);
        });
    }

    public function index(Request $request): JsonResponse
    {
        $perPage = $request->input('per_page', 20);
        $status = $request->input('status');
        $type = $request->input('type');

        $transactions = $this->transactionRepository->getAll($perPage, $status, $type);

        return $this->successResponse(
            TransactionDetailResource::collection($transactions),
            'Transactions retrieved successfully'
        );
    }

    public function pendingReview(Request $request): JsonResponse
    {
        $transactions = $this->transactionRepository->getPendingReview();

        return $this->successResponse(
            TransactionDetailResource::collection($transactions),
            'Pending review transactions retrieved successfully'
        );
    }

    public function approve(string $id, ApproveTransactionRequest $request): JsonResponse
    {
        try {
            $transaction = $this->transactionRepository->find($id);

            if (!$transaction) {
                return $this->errorResponse('Transaction not found', 'TRANSACTION_NOT_FOUND', 404);
            }

            $result = $this->approvalService->approve($transaction, $request->user()->id);

            return $this->successResponse(
                new TransactionDetailResource($result),
                'Transaction approved successfully'
            );
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 'APPROVAL_FAILED', 400);
        }
    }

    public function reject(string $id, Request $request): JsonResponse
    {
        try {
            $transaction = $this->transactionRepository->find($id);

            if (!$transaction) {
                return $this->errorResponse('Transaction not found', 'TRANSACTION_NOT_FOUND', 404);
            }

            $result = $this->approvalService->reject($transaction, $request->user()->id, $request->input('reason'));

            return $this->successResponse(
                new TransactionDetailResource($result),
                'Transaction rejected successfully'
            );
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 'REJECTION_FAILED', 400);
        }
    }
}
