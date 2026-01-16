<?php

namespace App\Models;

use App\Enums\CurrencyEnum;
use App\Enums\WalletStatusEnum;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Model;

class Wallet extends Model
{
    use HasFactory, SoftDeletes, HasUuids;

    protected $fillable = [
        'user_id',
        'currency',
        'balance',
        'status',
        'block_reason',
    ];

    protected function casts(): array
    {
        return [
            'balance' => 'decimal:2',
            'currency' => CurrencyEnum::class,
            'status' => WalletStatusEnum::class,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function outgoingTransfers(): HasMany
    {
        return $this->hasMany(Transfer::class, 'from_wallet_id');
    }

    public function incomingTransfers(): HasMany
    {
        return $this->hasMany(Transfer::class, 'to_wallet_id');
    }

    public function blocks(): HasMany
    {
        return $this->hasMany(WalletBlock::class);
    }

    public function scopeActive($query)
    {
        return $query->where('status', WalletStatusEnum::ACTIVE);
    }

    public function scopeBlocked($query)
    {
        return $query->where('status', WalletStatusEnum::BLOCKED);
    }

    public function scopeByCurrency($query, CurrencyEnum $currency)
    {
        return $query->where('currency', $currency);
    }

    public function scopeForUser($query, string $userId)
    {
        return $query->where('user_id', $userId);
    }

    public function getFormattedBalanceAttribute(): string
    {
        return number_format($this->balance, 2) . ' ' . $this->currency->value;
    }

    public function isActive(): bool
    {
        return $this->status === WalletStatusEnum::ACTIVE;
    }

    public function isBlocked(): bool
    {
        return $this->status === WalletStatusEnum::BLOCKED;
    }

    public function hasSufficientBalance(float $amount): bool
    {
        return $this->balance >= $amount;
    }
}
