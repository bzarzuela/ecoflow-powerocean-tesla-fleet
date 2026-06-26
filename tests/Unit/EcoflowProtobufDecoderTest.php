<?php

use App\Services\Ecoflow\Mqtt\EcoflowProtobufDecoder;
use Tests\Fixtures\EcoflowProtobufFixtures;

beforeEach(function () {
    $this->decoder = new EcoflowProtobufDecoder;
});

it('decodes ems heartbeat phase a data from mqtt protobuf payload', function () {
    $payload = $this->decoder->decode(EcoflowProtobufFixtures::emsHeartbeatPayload());

    expect($payload->emsHeartbeat)->not->toBeNull()
        ->and($payload->emsHeartbeat->phaseA->vol)->toEqualWithDelta(229.70134, 0.0001)
        ->and($payload->emsHeartbeat->phaseA->amp)->toEqualWithDelta(3.6087508, 0.0001)
        ->and($payload->emsHeartbeat->phaseA->actPwr)->toEqualWithDelta(-810.62787, 0.0001)
        ->and($payload->emsHeartbeat->phaseA->reactPwr)->toEqualWithDelta(173.24965, 0.0001)
        ->and($payload->emsHeartbeat->phaseA->apparentPwr)->toEqualWithDelta(828.9349, 0.0001);
});

it('decodes energy stream data from mqtt protobuf payload', function () {
    $payload = $this->decoder->decode(EcoflowProtobufFixtures::energyStreamPayload());

    expect($payload->energyStream)->not->toBeNull()
        ->and($payload->energyStream->loadW)->toBe(454.0)
        ->and($payload->energyStream->gridW)->toBe(-4.0)
        ->and($payload->energyStream->batteryW)->toBe(-458.0)
        ->and($payload->energyStream->soc)->toBe(72);
});
