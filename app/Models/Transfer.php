<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Illuminate\Database\Eloquent\Model;

class Transfer extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'from_wallet_id',
        'to_wallet_id',
        'transaction_id',
        'amount',
        'fee',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'fee' => 'decimal:2',
        ];
    }

    // Relationships
    public function fromWallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class, 'from_wallet_id');
    }

    public function toWallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class, 'to_wallet_id');
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    public function sender(): HasOneThrough
    {
        return $this->hasOneThrough(User::class, Wallet::class, 'user_id', 'id', 'from_wallet_id', 'id');
    }

    public function receiver(): HasOneThrough
    {
        return $this->hasOneThrough(User::class, Wallet::class, 'user_id', 'id', 'to_wallet_id', 'id');
    }
}
