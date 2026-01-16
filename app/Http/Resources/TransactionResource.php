<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TransactionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'wallet_id' => $this->wallet_id,
            'transaction_type' => $this->transaction_type->value,
            'amount' => (float) $this->amount,
            'fee' => (float) $this->fee,
            'total_amount' => (float) $this->total_amount,
            'currency' => $this->currency->value,
            'status' => $this->status->value,
            'description' => $this->description,
            'created_at' => $this->created_at->toISOString(),
            'transfer' => $this->whenLoaded('transfer', function () {
                return [
                    'from_wallet_id' => $this->transfer->from_wallet_id,
                    'to_wallet_id' => $this->transfer->to_wallet_id,
                ];
            }),
        ];
    }
}
