<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WalletResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'currency' => $this->currency->value,
            'balance' => (float) $this->balance,
            'formatted_balance' => $this->formatted_balance,
            'status' => $this->status->value,
            'block_reason' => $this->when($this->isBlocked(), $this->block_reason),
            'created_at' => $this->created_at->toISOString(),
            'updated_at' => $this->updated_at->toISOString(),
        ];
    }
}
