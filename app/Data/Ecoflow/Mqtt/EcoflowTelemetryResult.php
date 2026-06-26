<?php

namespace App\Data\Ecoflow\Mqtt;

readonly class EcoflowTelemetryResult
{
    /**
     * @param  array<int, EcoflowBatteryPackData>  $batteries
     */
    public function __construct(
        public string $serialNumber,
        public EcoflowPcsPhaseData $phaseA,
        public EcoflowPcsPhaseData $phaseB,
        public EcoflowPcsPhaseData $phaseC,
        public float $frequencyHz,
        public float $batteryPowerW,
        public float $busVolt,
        public int $bpAliveNum,
        public float $bpRemainWh,
        public ?EcoflowEnergyStreamData $energyStream,
        public array $batteries,
    ) {}
}
