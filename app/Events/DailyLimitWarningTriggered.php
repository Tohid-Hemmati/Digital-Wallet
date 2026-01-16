<?php

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class DailyLimitWarningTriggered
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public string $userId,
        public float $currentTotal,
        public float $limit
    ) {}
}
