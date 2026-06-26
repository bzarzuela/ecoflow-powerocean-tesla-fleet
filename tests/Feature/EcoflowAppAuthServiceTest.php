<?php

use App\Exceptions\Ecoflow\EcoflowAppAuthenticationException;
use App\Services\Ecoflow\App\EcoflowAppAuthService;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    config([
        'services.ecoflow_app.api_host' => 'https://api.ecoflow.com',
        'services.ecoflow_app.email' => 'user@example.com',
        'services.ecoflow_app.password' => 'secret',
        'services.ecoflow_app.timeout' => 15,
    ]);
});

it('logs in with base64 encoded password', function () {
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
    ]);

    $session = app(EcoflowAppAuthService::class)->login();

    expect($session->token)->toBe('test-token')
        ->and($session->userId)->toBe('12345');

    Http::assertSent(function ($request) {
        return $request->url() === 'https://api.ecoflow.com/auth/login'
            && $request['email'] === 'user@example.com'
            && $request['password'] === base64_encode('secret')
            && $request['scene'] === 'IOT_APP'
            && $request['userType'] === 'ECOFLOW';
    });
});

it('fetches mqtt credentials with bearer token', function () {
    Http::preventStrayRequests();

    Http::fake([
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

    $credentials = app(EcoflowAppAuthService::class)->getMqttCredentials('test-token');

    expect($credentials->certificateAccount)->toBe('open-account')
        ->and($credentials->certificatePassword)->toBe('mqtt-password')
        ->and($credentials->host)->toBe('mqtt-e.ecoflow.com')
        ->and($credentials->port)->toBe(8883);

    Http::assertSent(function ($request) {
        return $request->url() === 'https://api.ecoflow.com/iot-auth/app/certification'
            && $request->hasHeader('Authorization', 'Bearer test-token');
    });
});

it('throws when app credentials are not configured', function () {
    config([
        'services.ecoflow_app.email' => '',
        'services.ecoflow_app.password' => '',
    ]);

    app(EcoflowAppAuthService::class)->login();
})->throws(EcoflowAppAuthenticationException::class, 'Ecoflow app credentials are not configured.');

it('throws when login fails', function () {
    Http::preventStrayRequests();

    Http::fake([
        'api.ecoflow.com/auth/login' => Http::response([
            'code' => '2026',
            'message' => 'Invalid credentials',
        ]),
    ]);

    app(EcoflowAppAuthService::class)->login();
})->throws(EcoflowAppAuthenticationException::class, 'Invalid credentials');
