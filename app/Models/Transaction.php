<?php

namespace App\Models;

use App\Enums\CurrencyEnum;
use App\Enums\TransactionStatusEnum;
use App\Enums\TransactionTypeEnum;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    use HasFactory, SoftDeletes, HasUuids;

    protected $fillable = [
        'wallet_id',
        'transaction_type',
        'amount',
        'fee',
        'currency',
        'status',
        'related_transaction_id',
        'description',
        'metadata',
        'idempotency_key',
        'reviewed_by',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'fee' => 'decimal:2',
            'currency' => CurrencyEnum::class,
            'transaction_type' => TransactionTypeEnum::class,
            'status' => TransactionStatusEnum::class,
            'metadata' => 'array',
            'reviewed_at' => 'datetime',
        ];
    }

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class);
    }

    public function user(): HasOneThrough
    {
        return $this->hasOneThrough(User::class, Wallet::class, 'user_id', 'id', 'wallet_id', 'id');
    }

    public function transfer(): HasOne
    {
        return $this->hasOne(Transfer::class);
    }

    public function relatedTransaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class, 'related_transaction_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', TransactionStatusEnum::COMPLETED);
    }

    public function scopePending($query)
    {
        return $query->where('status', TransactionStatusEnum::PENDING);
    }

    public function scopePendingReview($query)
    {
        return $query->where('status', TransactionStatusEnum::PENDING_REVIEW);
    }

    public function scopeByType($query, TransactionTypeEnum $type)
    {
        return $query->where('transaction_type', $type);
    }

    public function scopeByDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('created_at', [$startDate, $endDate]);
    }

    public function scopeForWallet($query, string $walletId)
    {
        return $query->where('wallet_id', $walletId);
    }

    // Helpers
    public function isCompleted(): bool
    {
        return $this->status === TransactionStatusEnum::COMPLETED;
    }

    public function isPending(): bool
    {
        return $this->status === TransactionStatusEnum::PENDING;
    }

    public function isPendingReview(): bool
    {
        return $this->status === TransactionStatusEnum::PENDING_REVIEW;
    }

    public function getTotalAmountAttribute(): float
    {
        return (float) bcadd($this->amount, $this->fee, 2);
    }
}
