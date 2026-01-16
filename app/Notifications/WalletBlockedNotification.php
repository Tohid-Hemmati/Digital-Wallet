<?php

namespace App\Notifications;

use App\Models\Wallet;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class WalletBlockedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public Wallet $wallet,
        public string $reason
    ) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        return [
            'wallet_id' => $this->wallet->id,
            'reason' => $this->reason,
            'message' => 'Your wallet has been blocked: ' . $this->reason,
        ];
    }
}
