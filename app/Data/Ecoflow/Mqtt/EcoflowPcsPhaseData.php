<?php

namespace App\Data\Ecoflow\Mqtt;

readonly class EcoflowPcsPhaseData
{
    public function __construct(
        public float $vol,
        public float $amp,
        public float $actPwr,
        public float $reactPwr,
        public float $apparentPwr,
    ) {}

    public static function empty(): self
    {
        return new self(0, 0, 0, 0, 0);
    }
}
