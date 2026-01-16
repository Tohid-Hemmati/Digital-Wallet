<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Repositories\Contracts\WalletRepositoryInterface;
use App\Repositories\Contracts\TransactionRepositoryInterface;
use App\Repositories\Contracts\TransferRepositoryInterface;
use App\Repositories\Contracts\FraudAlertRepositoryInterface;
use App\Repositories\Eloquent\WalletRepository;
use App\Repositories\Eloquent\TransactionRepository;
use App\Repositories\Eloquent\TransferRepository;
use App\Repositories\Eloquent\FraudAlertRepository;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(
            WalletRepositoryInterface::class,
            WalletRepository::class
        );
        
        $this->app->bind(
            TransactionRepositoryInterface::class,
            TransactionRepository::class
        );
        
        $this->app->bind(
            TransferRepositoryInterface::class,
            TransferRepository::class
        );
        
        $this->app->bind(
            FraudAlertRepositoryInterface::class,
            FraudAlertRepository::class
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
