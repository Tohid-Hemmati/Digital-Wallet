<?php

namespace App\Repositories\Eloquent;

use App\Models\Wallet;
use App\Repositories\Contracts\WalletRepositoryInterface;
use App\Enums\CurrencyEnum;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class WalletRepository implements WalletRepositoryInterface
{
    public function find(string $id): ?Wallet
    {
        return Wallet::find($id);
    }

    public function findByUserAndCurrency(string $userId, CurrencyEnum $currency): ?Wallet
    {
        return Wallet::where('user_id', $userId)
            ->where('currency', $currency)
            ->first();
    }

    public function create(array $data): Wallet
    {
        return Wallet::create($data);
    }

    public function update(Wallet $wallet, array $data): Wallet
    {
        $wallet->update($data);
        return $wallet->fresh();
    }

    public function updateBalance(Wallet $wallet, float $amount): bool
    {
        return $wallet->increment('balance', $amount);
    }

    public function getUserWallets(string $userId): Collection
    {
        return Wallet::where('user_id', $userId)->get();
    }

    public function getStatementWithBalance(
        string $walletId,
        int $perPage = 20,
        ?string $startDate = null,
        ?string $endDate = null
    ): LengthAwarePaginator {
        $wallet = Wallet::find($walletId);
        if (!$wallet) {
            throw new \InvalidArgumentException("Wallet not found: {$walletId}");
        }
        $initialBalance = $wallet->balance;

        $query = DB::table('transactions as t')
            ->leftJoin('transfers as tr', 't.id', '=', 'tr.transaction_id')
            ->leftJoin('wallets as w_from', 'tr.from_wallet_id', '=', 'w_from.id')
            ->leftJoin('wallets as w_to', 'tr.to_wallet_id', '=', 'w_to.id')
            ->leftJoin('users as u_sender', 'w_from.user_id', '=', 'u_sender.id')
            ->leftJoin('users as u_receiver', 'w_to.user_id', '=', 'u_receiver.id')
            ->where('t.wallet_id', $walletId)
            ->whereNull('t.deleted_at')
            ->select([
                't.id',
                't.transaction_type',
                't.amount',
                't.fee',
                't.currency',
                't.status',
                't.description',
                't.created_at',
                'tr.from_wallet_id',
                'tr.to_wallet_id',
                'u_sender.name as sender_name',
                'u_receiver.name as receiver_name',
            ])
            ->orderBy('t.created_at', 'desc');

        if ($startDate) {
            $query->where('t.created_at', '>=', $startDate);
        }

        if ($endDate) {
            $query->where('t.created_at', '<=', $endDate);
        }

        $transactions = $query->paginate($perPage);

        $runningBalance = $initialBalance;
        $transactions->getCollection()->transform(function ($transaction) use (&$runningBalance, $walletId) {
            $amount = (float) $transaction->amount;
            $fee = (float) $transaction->fee;

            $balanceChange = match($transaction->transaction_type) {
                'deposit' => $amount,
                'withdrawal' => -$amount,
                'transfer' => ($transaction->to_wallet_id && $transaction->to_wallet_id === $walletId)
                    ? $amount 
                    : -($amount + $fee),
                'refund' => $amount,
                default => 0,
            };

            $runningBalance -= $balanceChange;
            $transaction->running_balance = round($runningBalance, 2);
            $transaction->balance_change = $balanceChange;

            return $transaction;
        });

        $transactions->setCollection($transactions->getCollection()->reverse()->values());

        return $transactions;
    }
}
