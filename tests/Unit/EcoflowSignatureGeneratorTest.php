<?php

use App\Services\Ecoflow\EcoflowSignatureGenerator;

beforeEach(function () {
    $this->generator = new EcoflowSignatureGenerator;
});

it('generates the official documentation signature example', function () {
    $accessKey = 'Fp4SvIprYSDPXtYJidEtUAd1o';
    $secretKey = 'WIbFEKre0s6sLnh4ei7SPUeYnptHG6V';
    $nonce = '345164';
    $timestamp = '1671171709428';
    $parameters = [
        'sn' => '123456789',
        'params' => [
            'cmdSet' => 11,
            'id' => 24,
            'eps' => 0,
        ],
    ];

    $signString = $this->generator->buildSignString($accessKey, $nonce, $timestamp, $parameters);

    expect($signString)->toBe(
        'params.cmdSet=11&params.eps=0&params.id=24&sn=123456789&accessKey=Fp4SvIprYSDPXtYJidEtUAd1o&nonce=345164&timestamp=1671171709428'
    );

    expect($this->generator->generate($accessKey, $secretKey, $nonce, $timestamp, $parameters))
        ->toBe('07c13b65e037faf3b153d51613638fa80003c4c38d2407379a7f52851af1473e');
});

it('flattens nested parameters from the documentation', function () {
    $parameters = [
        'name' => 'demo1',
        'ids' => [1, 2, 3],
        'deviceInfo' => [
            'id' => 1,
        ],
        'deviceList' => [
            ['id' => 1],
            ['id' => 2],
        ],
    ];

    expect($this->generator->flattenParameters($parameters))->toBe([
        'name' => 'demo1',
        'ids[0]' => 1,
        'ids[1]' => 2,
        'ids[2]' => 3,
        'deviceInfo.id' => 1,
        'deviceList[0].id' => 1,
        'deviceList[1].id' => 2,
    ]);
});

it('sorts flattened parameters by ascii key order', function () {
    $signString = $this->generator->buildSignString(
        accessKey: 'test-access-key',
        nonce: '123456',
        timestamp: '1671171709428',
        parameters: [
            'z_param' => 'last',
            'a_param' => 'first',
        ],
    );

    expect($signString)->toBe(
        'a_param=first&z_param=last&accessKey=test-access-key&nonce=123456&timestamp=1671171709428'
    );
});
