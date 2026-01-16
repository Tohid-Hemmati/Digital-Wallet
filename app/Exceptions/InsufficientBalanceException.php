<?php

namespace App\Exceptions;

use App\Models\Wallet;
use Exception;

class InsufficientBalanceException extends Exception
{
    public function __construct(Wallet $wallet, float $required)
    {
        parent::__construct(
            "Insufficient balance. Required: {$required}, Available: {$wallet->balance}"
        );
    }
}
