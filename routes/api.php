<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\RateLimiter;
use App\Http\Controllers\Api\V1\Auth\AuthController;
use App\Http\Controllers\Api\V1\WalletController;
use App\Http\Controllers\Api\V1\TransactionController;
use App\Http\Controllers\Api\V1\Admin\TransactionController as AdminTransactionController;
use App\Http\Controllers\Api\V1\Admin\StatisticsController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

RateLimiter::for('api', function (Request $request) {
    return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
});

RateLimiter::for('transfer', function (Request $request) {
    return Limit::perMinute(10)->by($request->user()?->id ?: $request->ip());
});

RateLimiter::for('auth', function (Request $request) {
    return Limit::perMinute(5)->by($request->ip());
});

Route::prefix('v1')->group(function () {
    Route::middleware('throttle:auth')->group(function () {
        Route::post('/auth/register', [AuthController::class, 'register']);
        Route::post('/auth/login', [AuthController::class, 'login']);
    });

    Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);

        Route::apiResource('wallets', WalletController::class);
        Route::get('/wallets/{wallet}/balance', [WalletController::class, 'balance']);
        Route::get('/wallets/{wallet}/transactions', [WalletController::class, 'transactions']);

        Route::post('/transactions/deposit', [TransactionController::class, 'deposit']);
        Route::post('/transactions/withdraw', [TransactionController::class, 'withdraw']);
        Route::post('/transactions/transfer', [TransactionController::class, 'transfer'])
            ->middleware('throttle:transfer');
        Route::post('/transactions/{transaction}/refund', [TransactionController::class, 'refund']);
        Route::get('/transactions/{transaction}', [TransactionController::class, 'show']);
    });

    Route::middleware(['auth:sanctum', 'throttle:api'])->prefix('admin')->group(function () {
        Route::get('/transactions', [AdminTransactionController::class, 'index']);
        Route::get('/transactions/pending-review', [AdminTransactionController::class, 'pendingReview']);
        Route::post('/transactions/{transaction}/approve', [AdminTransactionController::class, 'approve']);
        Route::post('/transactions/{transaction}/reject', [AdminTransactionController::class, 'reject']);
        Route::get('/statistics', [StatisticsController::class, 'index']);
    });
});
