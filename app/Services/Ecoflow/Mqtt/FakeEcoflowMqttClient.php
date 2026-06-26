<?php

namespace App\Services\Ecoflow\Mqtt;

use App\Contracts\Ecoflow\EcoflowMqttClient as EcoflowMqttClientContract;
use App\Data\Ecoflow\App\EcoflowMqttCredentials;
use App\Data\Ecoflow\Mqtt\EcoflowDecodedMqttPayload;

class FakeEcoflowMqttClient implements EcoflowMqttClientContract
{
    public function __construct(
        private ?EcoflowDecodedMqttPayload $payload = null,
    ) {}

    public function fetchTelemetry(
        EcoflowMqttCredentials $credentials,
        string $userId,
        string $serialNumber,
        int $timeoutSeconds,
    ): ?EcoflowDecodedMqttPayload {
        return $this->payload;
    }
}
