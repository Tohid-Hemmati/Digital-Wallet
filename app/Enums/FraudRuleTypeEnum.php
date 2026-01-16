<?php

namespace App\Enums;

enum FraudRuleTypeEnum: string
{
    case RAPID_TRANSFERS = 'rapid_transfers';
    case DAILY_LIMIT_WARNING = 'daily_limit_warning';
    case NIGHT_TRANSACTION = 'night_transaction';
    case NEW_ACCOUNT_LARGE = 'new_account_large';
    case SAME_IP_DIFFERENT_ACCOUNT = 'same_ip_different_account';

    public function label(): string
    {
        return match($this) {
            self::RAPID_TRANSFERS => 'Rapid Transfers',
            self::DAILY_LIMIT_WARNING => 'Daily Limit Warning',
            self::NIGHT_TRANSACTION => 'Night Transaction',
            self::NEW_ACCOUNT_LARGE => 'New Account Large Transaction',
            self::SAME_IP_DIFFERENT_ACCOUNT => 'Same IP Different Account',
        };
    }
}
