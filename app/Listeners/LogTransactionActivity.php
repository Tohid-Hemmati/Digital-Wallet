<?php

namespace App\Listeners;

use App\Events\TransactionCompleted;
use App\Events\TransactionFailed;
use App\Events\SuspiciousActivityDetected;
use App\Events\WalletBlocked;
use App\Events\WalletUnblocked;
use Illuminate\Support\Facades\Log;

class LogTransactionActivity
{
    public function handle(TransactionCompleted|TransactionFailed|SuspiciousActivityDetected|WalletBlocked|WalletUnblocked $event): void
    {
        match (true) {
            $event instanceof TransactionCompleted => $this->logTransactionCompleted($event),
            $event instanceof TransactionFailed => $this->logTransactionFailed($event),
            $event instanceof SuspiciousActivityDetected => $this->logSuspiciousActivity($event),
            $event instanceof WalletBlocked => $this->logWalletBlocked($event),
            $event instanceof WalletUnblocked => $this->logWalletUnblocked($event),
        };
    }

    private function logTransactionCompleted(TransactionCompleted $event): void
    {
        Log::info('Transaction completed', [
            'transaction_id' => $event->transaction->id,
            'wallet_id' => $event->transaction->wallet_id,
            'amount' => $event->transaction->amount,
            'type' => $event->transaction->transaction_type->value,
        ]);
    }

    private function logTransactionFailed(TransactionFailed $event): void
    {
        Log::warning('Transaction failed', [
            'transaction_id' => $event->transaction->id,
            'wallet_id' => $event->transaction->wallet_id,
            'reason' => $event->reason,
        ]);
    }

    private function logSuspiciousActivity(SuspiciousActivityDetected $event): void
    {
        Log::warning('Suspicious activity detected', [
            'transaction_id' => $event->transaction?->id,
            'rule_type' => $event->ruleType,
            'metadata' => $event->metadata,
        ]);
    }

    private function logWalletBlocked(WalletBlocked $event): void
    {
        Log::info('Wallet blocked', [
            'wallet_id' => $event->wallet->id,
            'user_id' => $event->wallet->user_id,
            'reason' => $event->reason,
        ]);
    }

    private function logWalletUnblocked(WalletUnblocked $event): void
    {
        Log::info('Wallet unblocked', [
            'wallet_id' => $event->wallet->id,
            'user_id' => $event->wallet->user_id,
        ]);
    }
}
