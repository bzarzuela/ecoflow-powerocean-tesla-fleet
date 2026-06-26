<?php

namespace App\Console\Commands\Ecoflow;

use App\Exceptions\Ecoflow\EcoflowAppAuthenticationException;
use App\Services\Ecoflow\EcoflowPowerOceanService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('ecoflow:test-mqtt-telemetry
    {serialNumber : The serial number of the PowerOcean device}
')]
#[Description('Fetch real-time PowerOcean telemetry via the private app API and MQTT')]
class TestMqttTelemetryCommand extends Command
{
    public function handle(EcoflowPowerOceanService $powerOceanService): int
    {
        $email = (string) config('services.ecoflow_app.email');
        $password = (string) config('services.ecoflow_app.password');

        if ($email === '' || $password === '') {
            $this->error('Ecoflow app credentials are not configured. Set ECOFLOW_EMAIL and ECOFLOW_PASSWORD in .env.');

            return self::FAILURE;
        }

        $serialNumber = (string) $this->argument('serialNumber');

        try {
            $result = $powerOceanService->fetchTelemetry($serialNumber);
        } catch (EcoflowAppAuthenticationException $exception) {
            $this->error($exception->getMessage());

            if ($exception->apiCode !== null) {
                $this->line("API code: {$exception->apiCode}");
            }

            return self::FAILURE;
        }

        $this->info("MQTT telemetry retrieved for device [{$result->serialNumber}].");

        $this->table(
            ['Phase', 'Voltage (V)', 'Current (A)', 'Active (W)', 'Reactive (VAR)', 'Apparent (VA)'],
            [
                ['A', (string) $result->phaseA->vol, (string) $result->phaseA->amp, (string) $result->phaseA->actPwr, (string) $result->phaseA->reactPwr, (string) $result->phaseA->apparentPwr],
                ['B', (string) $result->phaseB->vol, (string) $result->phaseB->amp, (string) $result->phaseB->actPwr, (string) $result->phaseB->reactPwr, (string) $result->phaseB->apparentPwr],
                ['C', (string) $result->phaseC->vol, (string) $result->phaseC->amp, (string) $result->phaseC->actPwr, (string) $result->phaseC->reactPwr, (string) $result->phaseC->apparentPwr],
            ],
        );

        if ($result->energyStream !== null) {
            $this->newLine();
            $this->info('Energy stream:');
            $this->table(
                ['Metric', 'Value'],
                [
                    ['Load (W)', (string) $result->energyStream->loadW],
                    ['Grid (W)', (string) $result->energyStream->gridW],
                    ['Solar (W)', (string) $result->energyStream->solarW],
                    ['Battery (W)', (string) $result->energyStream->batteryW],
                    ['SOC (%)', (string) $result->energyStream->soc],
                ],
            );
        }

        return self::SUCCESS;
    }
}
