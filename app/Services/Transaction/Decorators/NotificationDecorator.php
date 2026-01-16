<?php

namespace App\Services\Transaction\Decorators;

use Illuminate\Support\Facades\Notification;
use App\Notifications\TransactionNotification;

class NotificationDecorator extends BaseTransactionDecorator
{
    public function execute(array $data): array
    {
        $result = parent::execute($data);

        if (isset($result['transaction']) && $result['transaction']->wallet) {
            $user = $result['transaction']->wallet->user;
            if ($user) {
                Notification::send($user, new TransactionNotification($result['transaction']));
            }
        }

        if (isset($result['transfer']) && $result['transfer']->toWallet) {
            $recipient = $result['transfer']->toWallet->user;
            if ($recipient) {
                Notification::send($recipient, new TransactionNotification($result['transaction']));
            }
        }

        return $result;
    }
}
