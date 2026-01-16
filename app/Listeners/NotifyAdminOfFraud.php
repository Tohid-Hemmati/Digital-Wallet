<?php

namespace App\Listeners;

use App\Events\SuspiciousActivityDetected;
use App\Models\User;
use App\Enums\UserRoleEnum;
use Illuminate\Support\Facades\Notification;
use App\Notifications\FraudAlertNotification;

class NotifyAdminOfFraud
{
    public function handle(SuspiciousActivityDetected $event): void
    {
        $admins = User::where('role', UserRoleEnum::ADMIN)->get();
        
        if ($admins->isNotEmpty()) {
            Notification::send(
                $admins,
                new FraudAlertNotification($event->transaction, $event->ruleType, $event->metadata)
            );
        }
    }
}
