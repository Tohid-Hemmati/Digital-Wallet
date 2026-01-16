<?php

namespace App\Repositories\Eloquent;

use App\Models\Transfer;
use App\Repositories\Contracts\TransferRepositoryInterface;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class TransferRepository implements TransferRepositoryInterface
{
    public function find(string $id): ?Transfer
    {
        return Transfer::find($id);
    }

    public function create(array $data): Transfer
    {
        return Transfer::create($data);
    }

    public function update(Transfer $transfer, array $data): Transfer
    {
        $transfer->update($data);
        return $transfer->fresh();
    }

    public function countUniqueRecipientsInTimeRange(
        string $userId,
        Carbon $startTime,
        Carbon $endTime
    ): int {
        $result = DB::table('transfers')
            ->join('wallets as from_wallet', 'transfers.from_wallet_id', '=', 'from_wallet.id')
            ->join('wallets as to_wallet', 'transfers.to_wallet_id', '=', 'to_wallet.id')
            ->where('from_wallet.user_id', $userId)
            ->whereBetween('transfers.created_at', [$startTime, $endTime])
            ->count(DB::raw('DISTINCT to_wallet.user_id'));
        
        return (int) $result;
    }

    public function getDailyTotalByUser(string $userId, Carbon $date): float
    {
        return (float) Transfer::join('wallets', 'transfers.from_wallet_id', '=', 'wallets.id')
            ->where('wallets.user_id', $userId)
            ->whereDate('transfers.created_at', $date)
            ->sum('transfers.amount');
    }

    public function getTransfersByUserInTimeRange(
        string $userId,
        Carbon $startTime,
        Carbon $endTime
    ): \Illuminate\Database\Eloquent\Collection {
        return Transfer::join('wallets', 'transfers.from_wallet_id', '=', 'wallets.id')
            ->where('wallets.user_id', $userId)
            ->whereBetween('transfers.created_at', [$startTime, $endTime])
            ->select('transfers.*')
            ->get();
    }
}
