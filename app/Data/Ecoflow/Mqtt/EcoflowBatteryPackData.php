<?php

namespace App\Data\Ecoflow\Mqtt;

readonly class EcoflowBatteryPackData
{
    public function __construct(
        public int $packIndex,
        public string $serialNumber,
        public int $soc,
        public float $realSoc,
        public int $soh,
        public float $powerW,
        public float $voltageV,
        public float $currentA,
        public float $remainingWh,
        public int $cycles,
        public float $temperatureEnvC,
        public float $temperatureMosC,
        public bool $isCharging,
    ) {}
}
