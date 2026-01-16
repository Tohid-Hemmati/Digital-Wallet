<?php

namespace App\Http\Requests\Transaction;

use App\Rules\SufficientBalance;
use App\Rules\ValidIdempotencyKey;
use App\Rules\WalletNotBlocked;
use App\Rules\WalletCurrencyMatch;
use Illuminate\Foundation\Http\FormRequest;

class WithdrawalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'wallet_id' => [
                'required',
                'uuid',
                'exists:wallets,id',
                new WalletNotBlocked($this->input('wallet_id')),
            ],
            'amount' => [
                'required',
                'numeric',
                'min:0.01',
                'max:10000',
                new SufficientBalance($this->input('wallet_id')),
            ],
            'currency' => [
                'required',
                'string',
                'in:TRY,USD,EUR',
                new WalletCurrencyMatch($this->input('wallet_id')),
            ],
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
            'wallet_id.exists' => 'Wallet not found.',
            'amount.min' => 'Amount must be greater than 0.',
            'amount.max' => 'Maximum single transaction is 10,000 TRY.',
            'currency.in' => 'Invalid currency. Allowed: TRY, USD, EUR.',
        ];
    }
}
