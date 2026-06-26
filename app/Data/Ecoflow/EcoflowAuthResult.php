<?php

namespace App\Data\Ecoflow;

readonly class EcoflowAuthResult
{
    /**
     * @param  array<int, array<string, mixed>>  $devices
     * @param  array<string, mixed>  $response
     */
    public function __construct(
        public array $devices,
        public array $response,
    ) {}
}
