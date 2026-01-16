<?php

namespace App\Notifications;

use App\Models\Transaction;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class FraudAlertNotification extends Notification
{
    use Queueable;

    public function __construct(
        public ?Transaction $transaction,
        public string $ruleType,
        public array $metadata = []
    ) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        return [
            'transaction_id' => $this->transaction?->id,
            'rule_type' => $this->ruleType,
            'metadata' => $this->metadata,
            'message' => 'Suspicious activity detected: ' . $this->ruleType,
        ];
    }
}
