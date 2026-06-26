<?php

namespace App\Services\Ecoflow;

use App\Contracts\Ecoflow\EcoflowMqttClient;
use App\Data\Ecoflow\Mqtt\EcoflowDecodedMqttPayload;
use App\Data\Ecoflow\Mqtt\EcoflowEmsHeartbeatData;
use App\Data\Ecoflow\Mqtt\EcoflowPcsPhaseData;
use App\Data\Ecoflow\Mqtt\EcoflowTelemetryResult;
use App\Exceptions\Ecoflow\EcoflowAppAuthenticationException;
use App\Services\Ecoflow\App\EcoflowAppAuthService;

class EcoflowPowerOceanService
{
    public function __construct(
        private EcoflowAppAuthService $appAuthService,
        private EcoflowMqttClient $mqttClient,
    ) {}

    public function fetchTelemetry(
        string $serialNumber,
        ?int $timeoutSeconds = null,
    ): EcoflowTelemetryResult {
        $session = $this->appAuthService->login();
        $credentials = $this->appAuthService->getMqttCredentials($session->token);

        $timeout = $timeoutSeconds ?? (int) config('services.ecoflow_app.mqtt_timeout', 20);

        $payload = $this->mqttClient->fetchTelemetry(
            credentials: $credentials,
            userId: $session->userId,
            serialNumber: $serialNumber,
            timeoutSeconds: $timeout,
        );

        if ($payload === null || ! $payload->hasTelemetry()) {
            throw new EcoflowAppAuthenticationException(
                'No telemetry data was received from the Ecoflow MQTT broker within the timeout period. '
                .'Check that the serial number is correct and the device is online in the EcoFlow app.',
            );
        }

        return $this->buildTelemetryResult($serialNumber, $payload);
    }

    private function buildTelemetryResult(
        string $serialNumber,
        EcoflowDecodedMqttPayload $payload,
    ): EcoflowTelemetryResult {
        $heartbeat = $payload->emsHeartbeat ?? new EcoflowEmsHeartbeatData(
            phaseA: EcoflowPcsPhaseData::empty(),
            phaseB: EcoflowPcsPhaseData::empty(),
            phaseC: EcoflowPcsPhaseData::empty(),
            frequencyHz: 0,
            batteryPowerW: 0,
            busVolt: 0,
            bpAliveNum: 0,
            bpRemainWh: 0,
        );

        return new EcoflowTelemetryResult(
            serialNumber: $serialNumber,
            phaseA: $heartbeat->phaseA,
            phaseB: $heartbeat->phaseB,
            phaseC: $heartbeat->phaseC,
            frequencyHz: $heartbeat->frequencyHz,
            batteryPowerW: $heartbeat->batteryPowerW,
            busVolt: $heartbeat->busVolt,
            bpAliveNum: $heartbeat->bpAliveNum,
            bpRemainWh: $heartbeat->bpRemainWh,
            energyStream: $payload->energyStream,
            batteries: $payload->batteries,
        );
    }
}
