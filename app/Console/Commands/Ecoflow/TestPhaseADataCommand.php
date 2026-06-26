<?php

namespace App\Console\Commands\Ecoflow;

use App\Exceptions\Ecoflow\EcoflowAuthenticationException;
use App\Services\Ecoflow\EcoflowAuthService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('ecoflow:test-phase-a
    {serialNumber : The serial number of the PowerOcean device}
')]
#[Description('Fetch Phase A real-time data for an Ecoflow device using credentials from .env')]
class TestPhaseADataCommand extends Command
{
    public function handle(EcoflowAuthService $authService): int
    {
        $accessKey = (string) config('services.ecoflow.access_key');
        $secretKey = (string) config('services.ecoflow.secret_key');

        if ($accessKey === '' || $secretKey === '') {
            $this->error('Ecoflow API credentials are not configured. Set ECOFLOW_ACCESS_KEY and ECOFLOW_SECRET_KEY in .env.');

            return self::FAILURE;
        }

        $serialNumber = (string) $this->argument('serialNumber');

        try {
            $result = $authService->getPhaseAData($serialNumber);
        } catch (EcoflowAuthenticationException $exception) {
            $this->error($exception->getMessage());

            if ($exception->apiCode !== null) {
                $this->line("API code: {$exception->apiCode}");
            }

            return self::FAILURE;
        }

        $this->info("Phase A data retrieved for device [{$result->serialNumber}].");

        $this->table(
            ['Metric', 'Value'],
            [
                ['Voltage (V)', (string) $result->phaseA->vol],
                ['Current (A)', (string) $result->phaseA->amp],
                ['Active Power (W)', (string) $result->phaseA->actPwr],
                ['Reactive Power (VAR)', (string) $result->phaseA->reactPwr],
                ['Apparent Power (VA)', (string) $result->phaseA->apparentPwr],
            ],
        );

        return self::SUCCESS;
    }
}
