<?php

namespace App\Listeners;

use App\Events\TransactionCompleted;
use App\Events\WalletBlocked;
use App\Events\WalletUnblocked;
use Illuminate\Support\Facades\Notification;
use App\Notifications\TransactionNotification;
use App\Notifications\WalletBlockedNotification;
use App\Notifications\WalletUnblockedNotification;

class SendUserNotification
{
    public function handle(TransactionCompleted|WalletBlocked|WalletUnblocked $event): void
    {
        match (true) {
            $event instanceof TransactionCompleted => $this->sendTransactionNotification($event),
            $event instanceof WalletBlocked => $this->sendWalletBlockedNotification($event),
            $event instanceof WalletUnblocked => $this->sendWalletUnblockedNotification($event),
        };
    }

    private function sendTransactionNotification(TransactionCompleted $event): void
    {
        if ($event->transaction->wallet && $event->transaction->wallet->user) {
            Notification::send(
                $event->transaction->wallet->user,
                new TransactionNotification($event->transaction)
            );
        }
    }

    private function sendWalletBlockedNotification(WalletBlocked $event): void
    {
        if ($event->wallet->user) {
            Notification::send(
                $event->wallet->user,
                new WalletBlockedNotification($event->wallet, $event->reason)
            );
        }
    }

    private function sendWalletUnblockedNotification(WalletUnblocked $event): void
    {
        if ($event->wallet->user) {
            Notification::send(
                $event->wallet->user,
                new WalletUnblockedNotification($event->wallet)
            );
        }
    }
}
