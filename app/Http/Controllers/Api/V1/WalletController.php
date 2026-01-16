<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Wallet\CreateWalletRequest;
use App\Http\Resources\WalletResource;
use App\Repositories\Contracts\WalletRepositoryInterface;
use App\Services\Wallet\WalletService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WalletController extends BaseApiController
{
    public function __construct(
        private WalletRepositoryInterface $walletRepository,
        private WalletService $walletService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $wallets = $this->walletRepository->getUserWallets($request->user()->id);

        return $this->successResponse(
            WalletResource::collection($wallets),
            'Wallets retrieved successfully'
        );
    }

    public function store(CreateWalletRequest $request): JsonResponse
    {
        $wallet = $this->walletService->create($request->validated(), $request->user()->id);

        return $this->successResponse(
            new WalletResource($wallet),
            'Wallet created successfully',
            201
        );
    }

    public function show(string $id, Request $request): JsonResponse
    {
        $wallet = $this->walletRepository->find($id);

        if (!$wallet) {
            return $this->errorResponse('Wallet not found', 'WALLET_NOT_FOUND', 404);
        }

        $this->authorize('view', $wallet);

        return $this->successResponse(
            new WalletResource($wallet),
            'Wallet retrieved successfully'
        );
    }

    public function balance(string $id, Request $request): JsonResponse
    {
        $wallet = $this->walletRepository->find($id);

        if (!$wallet) {
            return $this->errorResponse('Wallet not found', 'WALLET_NOT_FOUND', 404);
        }

        $this->authorize('view', $wallet);

        return $this->successResponse([
            'wallet_id' => $wallet->id,
            'balance' => $wallet->balance,
            'currency' => $wallet->currency->value,
            'formatted_balance' => $wallet->formatted_balance,
        ], 'Balance retrieved successfully');
    }

    public function transactions(string $id, Request $request): JsonResponse
    {
        $wallet = $this->walletRepository->find($id);

        if (!$wallet) {
            return $this->errorResponse('Wallet not found', 'WALLET_NOT_FOUND', 404);
        }

        $this->authorize('view', $wallet);

        $perPage = $request->input('per_page', 20);
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        $transactions = $this->walletRepository->getStatementWithBalance(
            $id,
            $perPage,
            $startDate,
            $endDate
        );

        return $this->successResponse($transactions, 'Transactions retrieved successfully');
    }
}
