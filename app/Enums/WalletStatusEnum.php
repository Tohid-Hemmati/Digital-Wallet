<?php

namespace App\Enums;

enum WalletStatusEnum: string
{
    case ACTIVE = 'active';
    case BLOCKED = 'blocked';

    public function label(): string
    {
        return match($this) {
            self::ACTIVE => 'Active',
            self::BLOCKED => 'Blocked',
        };
    }
}
