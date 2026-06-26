<?php

namespace App\Contracts\Ecoflow;

use App\Data\Ecoflow\App\EcoflowMqttCredentials;
use App\Data\Ecoflow\Mqtt\EcoflowDecodedMqttPayload;

interface EcoflowMqttClient
{
    public function fetchTelemetry(
        EcoflowMqttCredentials $credentials,
        string $userId,
        string $serialNumber,
        int $timeoutSeconds,
    ): ?EcoflowDecodedMqttPayload;
}
