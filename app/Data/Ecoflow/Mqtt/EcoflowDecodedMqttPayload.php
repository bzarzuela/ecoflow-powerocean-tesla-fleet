<?php

namespace App\Data\Ecoflow\Mqtt;

readonly class EcoflowDecodedMqttPayload
{
    /**
     * @param  array<int, EcoflowBatteryPackData>  $batteries
     */
    public function __construct(
        public array $batteries,
        public ?EcoflowEnergyStreamData $energyStream,
        public ?EcoflowEmsHeartbeatData $emsHeartbeat,
    ) {}

    public function hasTelemetry(): bool
    {
        return $this->emsHeartbeat !== null
            || $this->energyStream !== null
            || $this->batteries !== [];
    }
}
