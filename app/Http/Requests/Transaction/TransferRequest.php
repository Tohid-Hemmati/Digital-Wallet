<?php

namespace App\Http\Requests\Transaction;

use App\Rules\SufficientBalance;
use App\Rules\DailyLimitNotExceeded;
use App\Rules\MaxTransactionAmount;
use App\Rules\MaxTransfersPerHour;
use App\Rules\CurrencyMatch;
use App\Rules\WalletNotBlocked;
use App\Rules\ValidIdempotencyKey;
use Illuminate\Foundation\Http\FormRequest;

class TransferRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'from_wallet_id' => [
                'required',
                'uuid',
                'exists:wallets,id',
                new WalletNotBlocked($this->input('from_wallet_id')),
            ],
            'to_wallet_id' => [
                'required',
                'uuid',
                'exists:wallets,id',
                'different:from_wallet_id',
            ],
            'amount' => [
                'required',
                'numeric',
                'min:0.01',
                'max:10000',
                new MaxTransactionAmount(),
                new SufficientBalance($this->input('from_wallet_id')),
                new DailyLimitNotExceeded(),
                new MaxTransfersPerHour(),
                new CurrencyMatch($this->input('from_wallet_id'), $this->input('to_wallet_id')),
            ],
            'currency' => ['required', 'string', 'in:TRY,USD,EUR'],
            'description' => ['nullable', 'string', 'max:500'],
            'idempotency_key' => [
                'nullable',
                'string',
                'max:255',
                new ValidIdempotencyKey(),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'from_wallet_id.exists' => 'Source wallet not found.',
            'to_wallet_id.exists' => 'Destination wallet not found.',
            'to_wallet_id.different' => 'Cannot transfer to the same wallet.',
            'amount.min' => 'Amount must be greater than 0.',
            'amount.max' => 'Maximum single transaction is 10,000 TRY.',
            'currency.in' => 'Invalid currency. Allowed: TRY, USD, EUR.',
        ];
    }
}
