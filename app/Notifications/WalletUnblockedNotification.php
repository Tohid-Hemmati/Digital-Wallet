<?php

namespace App\Notifications;

use App\Models\Wallet;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class WalletUnblockedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public Wallet $wallet
    ) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        return [
            'wallet_id' => $this->wallet->id,
            'message' => 'Your wallet has been unblocked and is now active.',
        ];
    }
}
