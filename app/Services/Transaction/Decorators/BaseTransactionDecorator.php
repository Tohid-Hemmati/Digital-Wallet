<?php

namespace App\Services\Transaction\Decorators;

use App\Services\Transaction\TransferService;

abstract class BaseTransactionDecorator
{
    protected TransferService $service;

    public function __construct(TransferService $service)
    {
        $this->service = $service;
    }

    public function execute(array $data): array
    {
        return $this->service->execute($data);
    }
}
