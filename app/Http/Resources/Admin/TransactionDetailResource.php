<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TransactionDetailResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'wallet' => [
                'id' => $this->wallet->id,
                'user' => [
                    'id' => $this->wallet->user->id,
                    'name' => $this->wallet->user->name,
                    'email' => $this->wallet->user->email,
                ],
            ],
            'transaction_type' => $this->transaction_type->value,
            'amount' => (float) $this->amount,
            'fee' => (float) $this->fee,
            'currency' => $this->currency->value,
            'status' => $this->status->value,
            'metadata' => $this->metadata,
            'reviewed_by' => $this->when($this->reviewed_by, function () {
                return [
                    'id' => $this->reviewer->id,
                    'name' => $this->reviewer->name,
                ];
            }),
            'reviewed_at' => $this->reviewed_at?->toISOString(),
            'created_at' => $this->created_at->toISOString(),
        ];
    }
}
