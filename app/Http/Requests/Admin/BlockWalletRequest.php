<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class BlockWalletRequest extends FormRequest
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
            ],
            'reason' => ['required', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'wallet_id.required' => 'Wallet ID is required.',
            'wallet_id.exists' => 'Wallet not found.',
            'reason.required' => 'Block reason is required.',
        ];
    }
}
