<?php

namespace App\Repositories\Eloquent;

use App\Models\Transaction;
use App\Repositories\Contracts\TransactionRepositoryInterface;
use App\Enums\TransactionTypeEnum;
use App\Enums\TransactionStatusEnum;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class TransactionRepository implements TransactionRepositoryInterface
{
    public function find(string $id): ?Transaction
    {
        return Transaction::find($id);
    }

    public function create(array $data): Transaction
    {
        return Transaction::create($data);
    }

    public function update(Transaction $transaction, array $data): Transaction
    {
        $transaction->update($data);
        return $transaction->fresh();
    }

    public function findByWalletId(string $walletId, int $perPage = 15): LengthAwarePaginator
    {
        return Transaction::where('wallet_id', $walletId)
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);
    }

    public function findByUserId(string $userId, int $perPage = 15): LengthAwarePaginator
    {
        return Transaction::whereHas('wallet', function ($query) use ($userId) {
            $query->where('user_id', $userId);
        })
        ->orderBy('created_at', 'desc')
        ->paginate($perPage);
    }

    public function findByType(TransactionTypeEnum $type, int $perPage = 15): LengthAwarePaginator
    {
        return Transaction::where('transaction_type', $type)
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);
    }

    public function findByStatus(TransactionStatusEnum $status, int $perPage = 15): LengthAwarePaginator
    {
        return Transaction::where('status', $status)
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);
    }

    public function findByIdempotencyKey(string $key): ?Transaction
    {
        return Transaction::where('idempotency_key', $key)->first();
    }

    public function getDailyTotalByWallet(string $walletId, Carbon $date): float
    {
        return (float) Transaction::where('wallet_id', $walletId)
            ->whereDate('created_at', $date)
            ->where('status', TransactionStatusEnum::COMPLETED)
            ->sum('amount');
    }

    public function getUserSummary(string $userId, string $startDate, string $endDate): array
    {
        $transfers = DB::table('transactions as t')
            ->leftJoin('transfers as tr', 't.id', '=', 'tr.transaction_id')
            ->leftJoin('wallets as w', 't.wallet_id', '=', 'w.id')
            ->where('w.user_id', $userId)
            ->whereBetween('t.created_at', [$startDate, $endDate])
            ->selectRaw('
                t.transaction_type,
                t.status,
                COUNT(*) as transaction_count,
                SUM(CASE 
                    WHEN t.transaction_type = "transfer" AND tr.from_wallet_id = t.wallet_id 
                    THEN t.amount 
                    WHEN t.transaction_type = "withdrawal" 
                    THEN t.amount 
                    ELSE 0 
                END) as total_outgoing,
                SUM(CASE 
                    WHEN t.transaction_type = "transfer" AND tr.to_wallet_id = t.wallet_id 
                    THEN t.amount 
                    WHEN t.transaction_type = "deposit" 
                    THEN t.amount 
                    ELSE 0 
                END) as total_incoming,
                SUM(t.fee) as total_fees
            ')
            ->groupBy('t.transaction_type', 't.status')
            ->get();

        $summary = [
            'total_incoming' => 0,
            'total_outgoing' => 0,
            'total_fees' => 0,
            'transaction_count' => 0,
            'by_type' => [],
            'by_status' => [],
        ];

        foreach ($transfers as $row) {
            $summary['total_incoming'] += (float) $row->total_incoming;
            $summary['total_outgoing'] += (float) $row->total_outgoing;
            $summary['total_fees'] += (float) $row->total_fees;
            $summary['transaction_count'] += (int) $row->transaction_count;

            $type = $row->transaction_type;
            $status = $row->status;

            if (!isset($summary['by_type'][$type])) {
                $summary['by_type'][$type] = [
                    'count' => 0,
                    'total_amount' => 0,
                ];
            }

            if (!isset($summary['by_status'][$status])) {
                $summary['by_status'][$status] = [
                    'count' => 0,
                ];
            }

            $summary['by_type'][$type]['count'] += (int) $row->transaction_count;
            $summary['by_status'][$status]['count'] += (int) $row->transaction_count;
        }

        return $summary;
    }

    public function getAll(int $perPage = 20, ?string $status = null, ?string $type = null): LengthAwarePaginator
    {
        $query = Transaction::with(['wallet.user', 'transfer', 'reviewer'])
            ->orderBy('created_at', 'desc');

        if ($status) {
            $query->where('status', TransactionStatusEnum::from($status));
        }

        if ($type) {
            $query->where('transaction_type', TransactionTypeEnum::from($type));
        }

        return $query->paginate($perPage);
    }

    public function getPendingReview(): \Illuminate\Database\Eloquent\Collection
    {
        return Transaction::with(['wallet.user', 'transfer', 'reviewer'])
            ->pendingReview()
            ->orderBy('created_at', 'asc')
            ->get();
    }
}
