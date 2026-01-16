<?php

namespace App\Providers;

use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use App\Events\TransactionCreated;
use App\Events\TransactionCompleted;
use App\Events\TransactionFailed;
use App\Events\SuspiciousActivityDetected;
use App\Events\DailyLimitWarningTriggered;
use App\Events\WalletBlocked;
use App\Events\WalletUnblocked;
use App\Events\RefundProcessed;
use App\Listeners\LogTransactionActivity;
use App\Listeners\SendUserNotification;
use App\Listeners\NotifyAdminOfFraud;
use App\Listeners\InvalidateStatisticsCache;

class EventServiceProvider extends ServiceProvider
{
    /**
     * The event to listener mappings for the application.
     *
     * @var array<class-string, array<int, class-string>>
     */
    protected $listen = [
        TransactionCompleted::class => [
            LogTransactionActivity::class,
            SendUserNotification::class,
            InvalidateStatisticsCache::class,
        ],
        TransactionFailed::class => [
            LogTransactionActivity::class,
        ],
        SuspiciousActivityDetected::class => [
            NotifyAdminOfFraud::class,
            LogTransactionActivity::class,
        ],
        DailyLimitWarningTriggered::class => [
        ],
        WalletBlocked::class => [
            LogTransactionActivity::class,
            SendUserNotification::class,
        ],
        WalletUnblocked::class => [
            LogTransactionActivity::class,
            SendUserNotification::class,
        ],
        RefundProcessed::class => [
            LogTransactionActivity::class,
            SendUserNotification::class,
        ],
    ];

    /**
     * Register any events for your application.
     */
    public function boot(): void
    {

    }

    /**
     * Determine if events and listeners should be automatically discovered.
     */
    public function shouldDiscoverEvents(): bool
    {
        return false;
    }
}
