<?php

namespace App\Services\Fraud\Pipes;

interface FraudDetectionPipeInterface
{
    public function handle(array $data, \Closure $next): array;
}
