<?php

use App\Contracts\Ecoflow\EcoflowMqttClient;
use App\Data\Ecoflow\Mqtt\EcoflowDecodedMqttPayload;
use App\Data\Ecoflow\Mqtt\EcoflowEmsHeartbeatData;
use App\Data\Ecoflow\Mqtt\EcoflowEnergyStreamData;
use App\Data\Ecoflow\Mqtt\EcoflowPcsPhaseData;
use App\Exceptions\Ecoflow\EcoflowAppAuthenticationException;
use App\Services\Ecoflow\EcoflowPowerOceanService;
use App\Services\Ecoflow\Mqtt\FakeEcoflowMqttClient;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    config([
        'services.ecoflow_app.api_host' => 'https://api.ecoflow.com',
        'services.ecoflow_app.email' => 'user@example.com',
        'services.ecoflow_app.password' => 'secret',
        'services.ecoflow_app.timeout' => 15,
        'services.ecoflow_app.mqtt_timeout' => 20,
    ]);
});

it('fetches telemetry via app login and mqtt client', function () {
    Http::preventStrayRequests();

    Http::fake([
        'api.ecoflow.com/auth/login' => Http::response([
            'code' => '0',
            'message' => 'Success',
            'data' => [
                'token' => 'test-token',
                'user' => ['userId' => '12345'],
            ],
        ]),
        'api.ecoflow.com/iot-auth/app/certification' => Http::response([
            'code' => '0',
            'message' => 'Success',
            'data' => [
                'certificateAccount' => 'open-account',
                'certificatePassword' => 'mqtt-password',
                'url' => 'mqtt-e.ecoflow.com',
                'port' => '8883',
                'protocol' => 'mqtts',
            ],
        ]),
    ]);

    $mqttPayload = new EcoflowDecodedMqttPayload(
        batteries: [],
        energyStream: new EcoflowEnergyStreamData(454.0, -4.0, 0.0, -458.0, 72),
        emsHeartbeat: new EcoflowEmsHeartbeatData(
            phaseA: new EcoflowPcsPhaseData(229.70134, 3.6087508, -810.62787, 173.24965, 828.9349),
            phaseB: EcoflowPcsPhaseData::empty(),
            phaseC: EcoflowPcsPhaseData::empty(),
            frequencyHz: 50.0,
            batteryPowerW: -458.0,
            busVolt: 0,
            bpAliveNum: 2,
            bpRemainWh: 10000,
        ),
    );

    app()->instance(EcoflowMqttClient::class, new FakeEcoflowMqttClient($mqttPayload));

    $result = app(EcoflowPowerOceanService::class)->fetchTelemetry('HJ31ZDH2ZF690029');

    expect($result->serialNumber)->toBe('HJ31ZDH2ZF690029')
        ->and($result->phaseA->vol)->toBe(229.70134)
        ->and($result->energyStream?->soc)->toBe(72);
});

it('throws when mqtt returns no telemetry', function () {
    Http::preventStrayRequests();

    Http::fake([
        'api.ecoflow.com/auth/login' => Http::response([
            'code' => '0',
            'message' => 'Success',
            'data' => [
                'token' => 'test-token',
                'user' => ['userId' => '12345'],
            ],
        ]),
        'api.ecoflow.com/iot-auth/app/certification' => Http::response([
            'code' => '0',
            'message' => 'Success',
            'data' => [
                'certificateAccount' => 'open-account',
                'certificatePassword' => 'mqtt-password',
                'url' => 'mqtt-e.ecoflow.com',
                'port' => '8883',
                'protocol' => 'mqtts',
            ],
        ]),
    ]);

    app()->instance(EcoflowMqttClient::class, new FakeEcoflowMqttClient(null));

    app(EcoflowPowerOceanService::class)->fetchTelemetry('HJ31ZDH2ZF690029');
})->throws(EcoflowAppAuthenticationException::class, 'No telemetry data was received from the Ecoflow MQTT broker within the timeout period.');
