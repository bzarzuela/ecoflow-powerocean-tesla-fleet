<?php

use Illuminate\Support\Facades\Http;

it('requires access and secret keys', function () {
    $this->artisan('ecoflow:test-auth')
        ->expectsOutputToContain('Both --access-key and --secret-key are required.')
        ->assertFailed();
});

it('authenticates successfully and lists devices', function () {
    Http::preventStrayRequests();

    Http::fake([
        'api.ecoflow.com/iot-open/sign/device/list' => Http::response([
            'code' => '0',
            'message' => 'Success',
            'data' => [
                [
                    'sn' => 'DCABZ1234',
                    'deviceName' => 'Delta Pro',
                    'online' => 1,
                ],
            ],
        ]),
    ]);

    $this->artisan('ecoflow:test-auth', [
        '--access-key' => 'test-access-key',
        '--secret-key' => 'test-secret-key',
    ])
        ->expectsOutputToContain('Authentication successful.')
        ->expectsOutputToContain('DCABZ1234')
        ->assertSuccessful();
});

it('reports authentication failures', function () {
    Http::preventStrayRequests();

    Http::fake([
        'api.ecoflow.com/iot-open/sign/device/list' => Http::response([
            'code' => '1001',
            'message' => 'signature is wrong',
        ]),
    ]);

    $this->artisan('ecoflow:test-auth', [
        '--access-key' => 'test-access-key',
        '--secret-key' => 'test-secret-key',
    ])
        ->expectsOutputToContain('signature is wrong')
        ->assertFailed();
});
