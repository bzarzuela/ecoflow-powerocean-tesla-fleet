<?php

use App\Data\Ecoflow\EcoflowAuthResult;
use App\Exceptions\Ecoflow\EcoflowAuthenticationException;
use App\Services\Ecoflow\EcoflowAuthService;
use Illuminate\Http\Client\Request;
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

it('authenticates by calling the device list endpoint with signed headers', function () {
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

    $result = app(EcoflowAuthService::class)->authenticate();

    expect($result)->toBeInstanceOf(EcoflowAuthResult::class)
        ->and($result->devices)->toHaveCount(1)
        ->and($result->devices[0]['sn'])->toBe('DCABZ1234');

    Http::assertSent(function (Request $request) {
        return $request->method() === 'GET'
            && $request->url() === 'https://api.ecoflow.com/iot-open/sign/device/list'
            && $request->hasHeader('accessKey', 'test-access-key')
            && preg_match('/^\d{6}$/', $request->header('nonce')[0]) === 1
            && preg_match('/^\d{13}$/', $request->header('timestamp')[0]) === 1
            && $request->header('sign')[0] !== '';
    });
});

it('throws when the ecoflow api returns a non-zero code', function () {
    Http::preventStrayRequests();

    Http::fake([
        'api.ecoflow.com/iot-open/sign/device/list' => Http::response([
            'code' => '1001',
            'message' => 'signature is wrong',
        ]),
    ]);

    app(EcoflowAuthService::class)->authenticate();
})->throws(EcoflowAuthenticationException::class, 'signature is wrong');

it('throws when credentials are not configured', function () {
    config([
        'services.ecoflow.access_key' => '',
        'services.ecoflow.secret_key' => '',
    ]);

    app(EcoflowAuthService::class)->authenticate();
})->throws(EcoflowAuthenticationException::class, 'Ecoflow API credentials are not configured.');

it('retrieves all quota for a device serial number', function () {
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

    $result = app(EcoflowAuthService::class)->getAllQuota('DCABZ1234');

    expect($result->serialNumber)->toBe('DCABZ1234')
        ->and($result->quotas)->toBe([
            'bmsMaster.soc' => '100',
            'bmsMaster.temp' => '34',
            'inv.cfgAcEnabled' => '0',
        ]);

    Http::assertSent(function (Request $request) {
        return $request->method() === 'GET'
            && str_starts_with($request->url(), 'https://api.ecoflow.com/iot-open/sign/device/quota/all')
            && $request->data()['sn'] === 'DCABZ1234'
            && $request->hasHeader('accessKey', 'test-access-key')
            && $request->header('sign')[0] !== '';
    });
});

it('throws when quota retrieval fails', function () {
    Http::preventStrayRequests();

    Http::fake([
        'api.ecoflow.com/iot-open/sign/device/quota/all*' => Http::response([
            'code' => '2001',
            'message' => 'device offline',
        ]),
    ]);

    app(EcoflowAuthService::class)->getAllQuota('DCABZ1234');
})->throws(EcoflowAuthenticationException::class, 'device offline');

it('retrieves phase a data for a device serial number', function () {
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

    $result = app(EcoflowAuthService::class)->getPhaseAData('HJ31ZDH2ZF690029');

    expect($result->serialNumber)->toBe('HJ31ZDH2ZF690029')
        ->and($result->phaseA->vol)->toBe(229.70134)
        ->and($result->phaseA->amp)->toBe(3.6087508)
        ->and($result->phaseA->actPwr)->toBe(-810.62787)
        ->and($result->phaseA->reactPwr)->toBe(173.24965)
        ->and($result->phaseA->apparentPwr)->toBe(828.9349);

    Http::assertSent(function (Request $request) {
        return $request->method() === 'POST'
            && $request->url() === 'https://api.ecoflow.com/iot-open/sign/device/quota'
            && $request->hasHeader('Content-Type', 'application/json;charset=UTF-8')
            && $request->data() === [
                'sn' => 'HJ31ZDH2ZF690029',
                'params' => [
                    'quotas' => ['pcsAPhase'],
                ],
            ];
    });
});

it('throws when phase a data retrieval fails', function () {
    Http::preventStrayRequests();

    Http::fake([
        'api.ecoflow.com/iot-open/sign/device/quota' => Http::response([
            'code' => '2001',
            'message' => 'device offline',
        ]),
    ]);

    app(EcoflowAuthService::class)->getPhaseAData('HJ31ZDH2ZF690029');
})->throws(EcoflowAuthenticationException::class, 'device offline');

it('throws when phase a data is missing from the response', function () {
    Http::preventStrayRequests();

    Http::fake([
        'api.ecoflow.com/iot-open/sign/device/quota' => Http::response([
            'code' => '0',
            'message' => 'Success',
            'data' => [],
        ]),
    ]);

    app(EcoflowAuthService::class)->getPhaseAData('HJ31ZDH2ZF690029');
})->throws(EcoflowAuthenticationException::class, 'Phase A data was not returned for this device.');
