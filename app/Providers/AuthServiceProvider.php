<?php

namespace App\Providers;

use App\Models\User;
use App\Models\Wallet;
use App\Models\Transaction;
use App\Policies\WalletPolicy;
use App\Policies\TransactionPolicy;
use App\Policies\UserPolicy;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        Wallet::class => WalletPolicy::class,
        Transaction::class => TransactionPolicy::class,
        User::class => UserPolicy::class,
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        Gate::define('access-admin-panel', function (User $user) {
            return $user->isAdmin();
        });

        Gate::define('approve-transaction', function (User $user) {
            return $user->isAdmin();
        });

        Gate::define('block-wallet', function (User $user) {
            return $user->isAdmin();
        });

        Gate::define('view-statistics', function (User $user) {
            return $user->isAdmin();
        });
    }
}
