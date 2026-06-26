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

    $this->artisan('ecoflow:test-quota', ['serialNumber' => 'DCABZ1234'])
        ->expectsOutputToContain('Ecoflow API credentials are not configured.')
        ->assertFailed();
});

it('retrieves and displays quota for a device serial number', function () {
    Http::preventStrayRequests();

    Http::fake([
        'api.ecoflow.com/iot-open/sign/device/quota/all*' => Http::response([
            'code' => '0',
            'message' => 'Success',
            'data' => [
                'bmsMaster.soc' => '100',
                'bmsMaster.temp' => '34',
                'inv.cfgAcEnabled' => '0',
            ],
        ]),
    ]);

    $this->artisan('ecoflow:test-quota', ['serialNumber' => 'DCABZ1234'])
        ->expectsOutputToContain('Quota retrieved for device [DCABZ1234].')
        ->expectsOutputToContain('bmsMaster.soc')
        ->expectsOutputToContain('inv.cfgAcEnabled')
        ->assertSuccessful();
});

it('reports quota retrieval failures', function () {
    Http::preventStrayRequests();

    Http::fake([
        'api.ecoflow.com/iot-open/sign/device/quota/all*' => Http::response([
            'code' => '2001',
            'message' => 'device offline',
        ]),
    ]);

    $this->artisan('ecoflow:test-quota', ['serialNumber' => 'DCABZ1234'])
        ->expectsOutputToContain('device offline')
        ->assertFailed();
});
