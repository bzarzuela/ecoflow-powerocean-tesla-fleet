<?php

namespace App\Data\Ecoflow\Mqtt;

readonly class EcoflowEmsHeartbeatData
{
    public function __construct(
        public EcoflowPcsPhaseData $phaseA,
        public EcoflowPcsPhaseData $phaseB,
        public EcoflowPcsPhaseData $phaseC,
        public float $frequencyHz,
        public float $batteryPowerW,
        public float $busVolt,
        public int $bpAliveNum,
        public float $bpRemainWh,
    ) {}
}
