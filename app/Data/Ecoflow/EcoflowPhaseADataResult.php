<?php

namespace App\Data\Ecoflow;

readonly class EcoflowPhaseADataResult
{
    /**
     * @param  array<string, mixed>  $response
     */
    public function __construct(
        public string $serialNumber,
        public EcoflowPhaseAData $phaseA,
        public array $response,
    ) {}
}
