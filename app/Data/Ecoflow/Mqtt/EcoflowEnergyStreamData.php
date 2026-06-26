<?php

namespace App\Data\Ecoflow\Mqtt;

readonly class EcoflowEnergyStreamData
{
    public function __construct(
        public float $loadW,
        public float $gridW,
        public float $solarW,
        public float $batteryW,
        public int $soc,
    ) {}
}
