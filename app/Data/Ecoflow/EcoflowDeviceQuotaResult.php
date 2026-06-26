<?php

namespace App\Data\Ecoflow;

readonly class EcoflowDeviceQuotaResult
{
    /**
     * @param  array<string, string|int|float>  $quotas
     * @param  array<string, mixed>  $response
     */
    public function __construct(
        public string $serialNumber,
        public array $quotas,
        public array $response,
    ) {}
}
