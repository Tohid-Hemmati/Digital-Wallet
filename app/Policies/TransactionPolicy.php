<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Transaction;

class TransactionPolicy
{
    public function view(User $user, Transaction $transaction): bool
    {
        return $user->id === $transaction->wallet->user_id || $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function approve(User $user, Transaction $transaction): bool
    {
        return $user->isAdmin();
    }

    public function refund(User $user, Transaction $transaction): bool
    {
        return $user->id === $transaction->wallet->user_id || $user->isAdmin();
    }
}
