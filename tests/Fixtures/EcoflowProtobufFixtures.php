<?php

namespace Tests\Fixtures;

class EcoflowProtobufFixtures
{
    public static function emsHeartbeatPayload(
        float $vol = 229.70134,
        float $amp = 3.6087508,
        float $actPwr = -810.62787,
        float $reactPwr = 173.24965,
        float $apparentPwr = 828.9349,
    ): string {
        $phase = self::encodeFloatField(1, $vol)
            .self::encodeFloatField(2, $amp)
            .self::encodeFloatField(3, $actPwr)
            .self::encodeFloatField(4, $reactPwr)
            .self::encodeFloatField(5, $apparentPwr);

        $heartbeat = self::encodeBytesField(12, $phase);

        $header = self::encodeBytesField(1, $heartbeat)
            .self::encodeIntField(8, 96)
            .self::encodeIntField(9, 1);

        return self::encodeBytesField(1, $header);
    }

    public static function energyStreamPayload(
        float $loadW = 454.0,
        float $gridW = -4.0,
        float $solarW = 0.0,
        float $batteryW = -458.0,
        int $soc = 72,
    ): string {
        $stream = self::encodeFloatField(1, $loadW)
            .self::encodeFloatField(2, $gridW)
            .self::encodeFloatField(3, $solarW)
            .self::encodeFloatField(4, $batteryW)
            .self::encodeIntField(5, $soc);

        $header = self::encodeBytesField(1, $stream)
            .self::encodeIntField(8, 96)
            .self::encodeIntField(9, 33);

        return self::encodeBytesField(1, $header);
    }

    private static function encodeIntField(int $fieldNumber, int $value): string
    {
        return self::encodeVarint(($fieldNumber << 3) | 0).self::encodeVarint($value);
    }

    private static function encodeFloatField(int $fieldNumber, float $value): string
    {
        return self::encodeVarint(($fieldNumber << 3) | 5).pack('g', $value);
    }

    private static function encodeBytesField(int $fieldNumber, string $bytes): string
    {
        return self::encodeVarint(($fieldNumber << 3) | 2).self::encodeVarint(strlen($bytes)).$bytes;
    }

    private static function encodeVarint(int $value): string
    {
        $bytes = '';

        while (($value & ~0x7F) !== 0) {
            $bytes .= chr(($value & 0x7F) | 0x80);
            $value >>= 7;
        }

        return $bytes.chr($value);
    }
}
