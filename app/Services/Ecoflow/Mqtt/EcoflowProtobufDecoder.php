<?php

namespace App\Services\Ecoflow\Mqtt;

use App\Data\Ecoflow\Mqtt\EcoflowBatteryPackData;
use App\Data\Ecoflow\Mqtt\EcoflowDecodedMqttPayload;
use App\Data\Ecoflow\Mqtt\EcoflowEmsHeartbeatData;
use App\Data\Ecoflow\Mqtt\EcoflowEnergyStreamData;
use App\Data\Ecoflow\Mqtt\EcoflowPcsPhaseData;

class EcoflowProtobufDecoder
{
    private const int CMD_FUNC_EMS = 96;

    private const int CMD_ID_EMS_HEARTBEAT = 1;

    private const int CMD_ID_BP_STATUS = 7;

    private const int CMD_ID_ENERGY_STREAM = 33;

    public function decode(string $raw): EcoflowDecodedMqttPayload
    {
        $batteries = [];
        $energyStream = null;
        $emsHeartbeat = null;

        $outer = $this->decodeFields($raw);

        foreach ($outer[1] ?? [] as $rawHeader) {
            if (! is_string($rawHeader)) {
                continue;
            }

            $header = $this->decodeFields($rawHeader);
            $cmdFunc = $this->getInt($header, 8);
            $cmdId = $this->getInt($header, 9);
            $encType = $this->getInt($header, 6);
            $seq = $this->getInt($header, 14);
            $pdata = $this->getBytes($header, 1);

            if ($pdata === '') {
                continue;
            }

            if ($encType === 1) {
                $pdata = $this->xorDecrypt($pdata, $seq);
            }

            if ($cmdFunc === self::CMD_FUNC_EMS && $cmdId === self::CMD_ID_EMS_HEARTBEAT) {
                $decoded = $this->decodeEmsHeartbeat($pdata);

                if ($decoded !== null) {
                    $emsHeartbeat = $decoded;
                }
            } elseif ($cmdFunc === self::CMD_FUNC_EMS && $cmdId === self::CMD_ID_BP_STATUS) {
                $batteries = array_merge($batteries, $this->decodeBpStaReport($pdata));
            } elseif ($cmdFunc === self::CMD_FUNC_EMS && $cmdId === self::CMD_ID_ENERGY_STREAM) {
                $energyStream = $this->decodeEnergyStream($pdata);
            }
        }

        return new EcoflowDecodedMqttPayload(
            batteries: $batteries,
            energyStream: $energyStream,
            emsHeartbeat: $emsHeartbeat,
        );
    }

    /**
     * @return array<int, list<int|float|string>>
     */
    private function decodeFields(string $data): array
    {
        $fields = [];
        $length = strlen($data);
        $pos = 0;

        while ($pos < $length) {
            [$tag, $pos] = $this->readVarint($data, $pos);
            $fieldNum = $tag >> 3;
            $wireType = $tag & 0x07;

            if ($wireType === 0) {
                [$value, $pos] = $this->readVarint($data, $pos);
            } elseif ($wireType === 1) {
                if ($pos + 8 > $length) {
                    break;
                }

                $value = unpack('P', substr($data, $pos, 8))[1];
                $pos += 8;
            } elseif ($wireType === 2) {
                [$fieldLength, $pos] = $this->readVarint($data, $pos);

                if ($pos + $fieldLength > $length) {
                    break;
                }

                $value = substr($data, $pos, $fieldLength);
                $pos += $fieldLength;
            } elseif ($wireType === 5) {
                if ($pos + 4 > $length) {
                    break;
                }

                $value = unpack('g', substr($data, $pos, 4))[1];
                $pos += 4;
            } else {
                break;
            }

            $fields[$fieldNum] ??= [];
            $fields[$fieldNum][] = $value;
        }

        return $fields;
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function readVarint(string $data, int $pos): array
    {
        $result = 0;
        $shift = 0;
        $length = strlen($data);

        while ($pos < $length) {
            $byte = ord($data[$pos]);
            $pos++;
            $result |= ($byte & 0x7F) << $shift;

            if (($byte & 0x80) === 0) {
                break;
            }

            $shift += 7;
        }

        return [$result, $pos];
    }

    /**
     * @param  array<int, list<int|float|string>>  $fields
     */
    private function getFloat(array $fields, int $fieldNum, float $default = 0.0): float
    {
        $values = $fields[$fieldNum] ?? null;

        if ($values === null) {
            return $default;
        }

        return (float) $values[0];
    }

    /**
     * @param  array<int, list<int|float|string>>  $fields
     */
    private function getInt(array $fields, int $fieldNum, int $default = 0): int
    {
        $values = $fields[$fieldNum] ?? null;

        if ($values === null) {
            return $default;
        }

        return (int) $values[0];
    }

    /**
     * @param  array<int, list<int|float|string>>  $fields
     */
    private function getBytes(array $fields, int $fieldNum): string
    {
        $values = $fields[$fieldNum] ?? null;

        if ($values === null || ! is_string($values[0])) {
            return '';
        }

        return $values[0];
    }

    /**
     * @param  array<int, list<int|float|string>>  $fields
     */
    private function getString(array $fields, int $fieldNum, string $default = ''): string
    {
        $values = $fields[$fieldNum] ?? null;

        if ($values === null || ! is_string($values[0])) {
            return $default;
        }

        return $values[0];
    }

    private function xorDecrypt(string $pdata, int $seq): string
    {
        $key = $seq & 0xFF;
        $decrypted = '';

        for ($i = 0; $i < strlen($pdata); $i++) {
            $decrypted .= chr(ord($pdata[$i]) ^ $key);
        }

        return $decrypted;
    }

    /**
     * @return list<EcoflowBatteryPackData>
     */
    private function decodeBpStaReport(string $pdata): array
    {
        $outer = $this->decodeFields($pdata);
        $packs = [];

        foreach ($outer[1] ?? [] as $rawPack) {
            if (! is_string($rawPack)) {
                continue;
            }

            $fields = $this->decodeFields($rawPack);
            $snRaw = $this->getString($fields, 16);
            $serialNumber = base64_decode($snRaw, true);

            if ($serialNumber === false) {
                $serialNumber = $snRaw;
            }

            $packIndex = $this->getInt($fields, 15);

            if ($packIndex <= 0) {
                continue;
            }

            $packs[] = new EcoflowBatteryPackData(
                packIndex: $packIndex,
                serialNumber: $serialNumber,
                soc: $this->getInt($fields, 2),
                realSoc: $this->getFloat($fields, 38),
                soh: $this->getInt($fields, 3),
                powerW: $this->getFloat($fields, 1),
                voltageV: $this->getFloat($fields, 9),
                currentA: $this->getFloat($fields, 10),
                remainingWh: $this->getFloat($fields, 54),
                cycles: $this->getInt($fields, 17),
                temperatureEnvC: $this->getFloat($fields, 25),
                temperatureMosC: $this->getFloat($fields, 19),
                isCharging: $this->getInt($fields, 50) === 1,
            );
        }

        return $packs;
    }

    private function decodePcsPhase(string $raw): EcoflowPcsPhaseData
    {
        $fields = $this->decodeFields($raw);

        return new EcoflowPcsPhaseData(
            vol: $this->getFloat($fields, 1),
            amp: $this->getFloat($fields, 2),
            actPwr: $this->getFloat($fields, 3),
            reactPwr: $this->getFloat($fields, 4),
            apparentPwr: $this->getFloat($fields, 5),
        );
    }

    private function decodeEmsHeartbeat(string $pdata): ?EcoflowEmsHeartbeatData
    {
        $fields = $this->decodeFields($pdata);

        $phaseA = isset($fields[12][0]) && is_string($fields[12][0])
            ? $this->decodePcsPhase($fields[12][0])
            : EcoflowPcsPhaseData::empty();
        $phaseB = isset($fields[13][0]) && is_string($fields[13][0])
            ? $this->decodePcsPhase($fields[13][0])
            : EcoflowPcsPhaseData::empty();
        $phaseC = isset($fields[14][0]) && is_string($fields[14][0])
            ? $this->decodePcsPhase($fields[14][0])
            : EcoflowPcsPhaseData::empty();

        $frequency = 0.0;

        if (isset($fields[15][0]) && is_string($fields[15][0])) {
            $loadFields = $this->decodeFields($fields[15][0]);
            $frequency = $this->getFloat($loadFields, 3);
        }

        return new EcoflowEmsHeartbeatData(
            phaseA: $phaseA,
            phaseB: $phaseB,
            phaseC: $phaseC,
            frequencyHz: $frequency,
            batteryPowerW: $this->getFloat($fields, 59),
            busVolt: $this->getFloat($fields, 16),
            bpAliveNum: $this->getInt($fields, 58),
            bpRemainWh: $this->getFloat($fields, 1),
        );
    }

    private function decodeEnergyStream(string $pdata): ?EcoflowEnergyStreamData
    {
        $fields = $this->decodeFields($pdata);

        return new EcoflowEnergyStreamData(
            loadW: $this->getFloat($fields, 1),
            gridW: $this->getFloat($fields, 2),
            solarW: $this->getFloat($fields, 3),
            batteryW: $this->getFloat($fields, 4),
            soc: $this->getInt($fields, 5),
        );
    }
}
