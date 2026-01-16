<?php

namespace App\Console\Commands;

use App\Services\Statistics\StatisticsService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class RefreshStatisticsCache extends Command
{
    protected $signature = 'stats:refresh-cache 
                            {--period=all : Period to refresh (daily, weekly, monthly, all)}';

    protected $description = 'Refresh statistics cache for admin dashboard';

    public function __construct(
        private StatisticsService $statisticsService
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $period = $this->option('period');

        $periods = $period === 'all' 
            ? ['daily', 'weekly', 'monthly'] 
            : [$period];

        $this->info("Refreshing statistics cache for: " . implode(', ', $periods));

        foreach ($periods as $periodValue) {
            $this->refreshPeriodCache($periodValue);
        }

        $this->info("Statistics cache refreshed successfully.");
        return Command::SUCCESS;
    }

    private function refreshPeriodCache(string $period): void
    {
        $this->line("Refreshing {$period} statistics...");

        try {
            $statistics = $this->statisticsService->getStatistics($period);
            
            $cacheKey = "statistics:{$period}";
            Cache::put($cacheKey, $statistics, now()->addHours(1));

            $this->info("✓ {$period} statistics cached successfully.");
        } catch (\Exception $e) {
            $this->error("Failed to refresh {$period} statistics: " . $e->getMessage());
        }
    }
}
