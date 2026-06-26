<?php

use Illuminate\Support\Facades\Http;

beforeEach(function () {
    config([
        'services.ecoflow.host' => 'https://api.ecoflow.com',
        'services.ecoflow.access_key' => 'test-access-key',
        'services.ecoflow.secret_key' => 'test-secret-key',
        'services.ecoflow.timeout' => 10,
        'services.ecoflow.connect_timeout' => 3,
    ]);
});

it('requires credentials to be configured in env', function () {
    config([
        'services.ecoflow.access_key' => '',
        'services.ecoflow.secret_key' => '',
    ]);

    $this->artisan('ecoflow:test-phase-a', ['serialNumber' => 'HJ31ZDH2ZF690029'])
        ->expectsOutputToContain('Ecoflow API credentials are not configured.')
        ->assertFailed();
});

it('retrieves and displays phase a data for a device serial number', function () {
    Http::preventStrayRequests();

    Http::fake([
        'api.ecoflow.com/iot-open/sign/device/quota' => Http::response([
            'code' => '0',
            'message' => 'Success',
            'data' => [
                'pcsAPhase' => [
                    'vol' => 229.70134,
                    'amp' => 3.6087508,
                    'actPwr' => -810.62787,
                    'reactPwr' => 173.24965,
                    'apparentPwr' => 828.9349,
                ],
            ],
        ]),
    ]);

    $this->artisan('ecoflow:test-phase-a', ['serialNumber' => 'HJ31ZDH2ZF690029'])
        ->expectsOutputToContain('Phase A data retrieved for device [HJ31ZDH2ZF690029].')
        ->expectsOutputToContain('Voltage (V)')
        ->expectsOutputToContain('Active Power (W)')
        ->assertSuccessful();
});

it('reports phase a retrieval failures', function () {
    Http::preventStrayRequests();

    Http::fake([
        'api.ecoflow.com/iot-open/sign/device/quota' => Http::response([
            'code' => '2001',
            'message' => 'device offline',
        ]),
    ]);

    $this->artisan('ecoflow:test-phase-a', ['serialNumber' => 'HJ31ZDH2ZF690029'])
        ->expectsOutputToContain('device offline')
        ->assertFailed();
});
