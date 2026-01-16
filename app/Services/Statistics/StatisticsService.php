<?php

namespace App\Services\Statistics;

use App\Repositories\Contracts\TransactionRepositoryInterface;
use App\Repositories\Contracts\TransferRepositoryInterface;
use App\Repositories\Contracts\FraudAlertRepositoryInterface;
use App\Enums\TransactionStatusEnum;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class StatisticsService
{
    public function __construct(
        private TransactionRepositoryInterface $transactionRepository,
        private TransferRepositoryInterface $transferRepository,
        private FraudAlertRepositoryInterface $fraudAlertRepository
    ) {}

    public function getDailyStatistics(string $walletId, Carbon $date): array
    {
        $dailyTotal = $this->transactionRepository->getDailyTotalByWallet($walletId, $date);

        return [
            'date' => $date->format('Y-m-d'),
            'total_amount' => $dailyTotal,
            'transaction_count' => $this->transactionRepository->findByWalletId($walletId)
                ->whereDate('created_at', $date)
                ->count(),
        ];
    }

    public function getUserDailyStatistics(string $userId, Carbon $date): array
    {
        $dailyTotal = $this->transferRepository->getDailyTotalByUser($userId, $date);

        return [
            'date' => $date->format('Y-m-d'),
            'total_amount' => $dailyTotal,
            'transfer_count' => $this->transferRepository->getTransfersByUserInTimeRange(
                $userId,
                $date->startOfDay(),
                $date->endOfDay()
            )->count(),
        ];
    }

    public function getUserSummary(string $userId, string $startDate, string $endDate): array
    {
        $cacheKey = "user_summary:{$userId}:{$startDate}:{$endDate}";
        
        return Cache::remember($cacheKey, 3600, function () use ($userId, $startDate, $endDate) {
            return $this->transactionRepository->getUserSummary($userId, $startDate, $endDate);
        });
    }

    public function invalidateUserSummaryCache(string $userId): void
    {

        $pattern = "user_summary:{$userId}:*";
        
        // Redis::connection()->eval("return redis.call('del', unpack(redis.call('keys', ARGV[1])))", 0, $pattern);
        
        Cache::forget($pattern);
    }

    public function getStatistics(string $period = 'daily'): array
    {
        $dateRange = $this->getDateRange($period);

        return [
            'period' => $period,
            'date_range' => [
                'start' => $dateRange['start']->toISOString(),
                'end' => $dateRange['end']->toISOString(),
            ],
            'transaction_volume' => $this->getTransactionVolume($dateRange),
            'transaction_count_by_type' => $this->getTransactionCountByType($dateRange),
            'transaction_count_by_status' => $this->getTransactionCountByStatus($dateRange),
            'total_fees_collected' => $this->getTotalFees($dateRange),
            'average_transaction_amount' => $this->getAverageTransactionAmount($dateRange),
            'top_users_by_volume' => $this->getTopUsersByVolume($dateRange),
            'currency_distribution' => $this->getCurrencyDistribution($dateRange),
            'fraud_statistics' => $this->getFraudStatistics($dateRange),
        ];
    }

    private function getDateRange(string $period): array
    {
        return match($period) {
            'daily' => [
                'start' => now()->startOfDay(),
                'end' => now()->endOfDay(),
            ],
            'weekly' => [
                'start' => now()->startOfWeek(),
                'end' => now()->endOfWeek(),
            ],
            'monthly' => [
                'start' => now()->startOfMonth(),
                'end' => now()->endOfMonth(),
            ],
            default => [
                'start' => now()->startOfDay(),
                'end' => now()->endOfDay(),
            ],
        };
    }

    private function getTransactionVolume(array $dateRange): float
    {
        return (float) DB::table('transactions')
            ->whereBetween('created_at', [$dateRange['start'], $dateRange['end']])
            ->where('status', TransactionStatusEnum::COMPLETED->value)
            ->sum('amount');
    }

    private function getTransactionCountByType(array $dateRange): array
    {
        return DB::table('transactions')
            ->whereBetween('created_at', [$dateRange['start'], $dateRange['end']])
            ->select('transaction_type', DB::raw('COUNT(*) as count'))
            ->groupBy('transaction_type')
            ->pluck('count', 'transaction_type')
            ->toArray();
    }

    private function getTransactionCountByStatus(array $dateRange): array
    {
        return DB::table('transactions')
            ->whereBetween('created_at', [$dateRange['start'], $dateRange['end']])
            ->select('status', DB::raw('COUNT(*) as count'))
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();
    }

    private function getTotalFees(array $dateRange): float
    {
        return (float) DB::table('transactions')
            ->whereBetween('created_at', [$dateRange['start'], $dateRange['end']])
            ->where('status', TransactionStatusEnum::COMPLETED->value)
            ->sum('fee');
    }

    private function getAverageTransactionAmount(array $dateRange): float
    {
        $avg = DB::table('transactions')
            ->whereBetween('created_at', [$dateRange['start'], $dateRange['end']])
            ->where('status', TransactionStatusEnum::COMPLETED->value)
            ->avg('amount');

        return round((float) $avg, 2);
    }

    private function getTopUsersByVolume(array $dateRange, int $limit = 10): array
    {
        return DB::table('transactions as t')
            ->join('wallets as w', 't.wallet_id', '=', 'w.id')
            ->join('users as u', 'w.user_id', '=', 'u.id')
            ->whereBetween('t.created_at', [$dateRange['start'], $dateRange['end']])
            ->where('t.status', TransactionStatusEnum::COMPLETED->value)
            ->select('u.id', 'u.name', 'u.email', DB::raw('SUM(t.amount) as total_volume'))
            ->groupBy('u.id', 'u.name', 'u.email')
            ->orderBy('total_volume', 'desc')
            ->limit($limit)
            ->get()
            ->map(function ($user) {
                return [
                    'user_id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'total_volume' => (float) $user->total_volume,
                ];
            })
            ->toArray();
    }

    private function getCurrencyDistribution(array $dateRange): array
    {
        $total = DB::table('transactions')
            ->whereBetween('created_at', [$dateRange['start'], $dateRange['end']])
            ->where('status', TransactionStatusEnum::COMPLETED->value)
            ->sum('amount');

        $byCurrency = DB::table('transactions')
            ->whereBetween('created_at', [$dateRange['start'], $dateRange['end']])
            ->where('status', TransactionStatusEnum::COMPLETED->value)
            ->select('currency', DB::raw('SUM(amount) as total'))
            ->groupBy('currency')
            ->pluck('total', 'currency')
            ->toArray();

        $distribution = [];
        foreach ($byCurrency as $currency => $amount) {
            $distribution[$currency] = [
                'amount' => (float) $amount,
                'percentage' => $total > 0 ? round((($amount / $total) * 100), 2) : 0,
            ];
        }

        return $distribution;
    }

    private function getFraudStatistics(array $dateRange): array
    {
        $flaggedCount = DB::table('fraud_alerts')
            ->whereBetween('created_at', [$dateRange['start'], $dateRange['end']])
            ->count();

        $approvedCount = DB::table('transactions')
            ->whereBetween('created_at', [$dateRange['start'], $dateRange['end']])
            ->where('status', TransactionStatusEnum::COMPLETED->value)
            ->whereNotNull('reviewed_by')
            ->count();

        $rejectedCount = DB::table('transactions')
            ->whereBetween('created_at', [$dateRange['start'], $dateRange['end']])
            ->where('status', TransactionStatusEnum::FAILED->value)
            ->whereNotNull('reviewed_by')
            ->count();

        return [
            'flagged_transactions' => $flaggedCount,
            'approved_count' => $approvedCount,
            'rejected_count' => $rejectedCount,
            'approval_rate' => ($approvedCount + $rejectedCount) > 0 
                ? round(($approvedCount / ($approvedCount + $rejectedCount)) * 100, 2) 
                : 0,
        ];
    }
}
