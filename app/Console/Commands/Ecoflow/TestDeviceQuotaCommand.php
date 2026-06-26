<?php

namespace App\Console\Commands\Ecoflow;

use App\Exceptions\Ecoflow\EcoflowAuthenticationException;
use App\Services\Ecoflow\EcoflowAuthService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('ecoflow:test-quota
    {serialNumber : The serial number of the PowerOcean device}
')]
#[Description('Fetch all quota values for an Ecoflow device using credentials from .env')]
class TestDeviceQuotaCommand extends Command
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
            $result = $authService->getAllQuota($serialNumber);
        } catch (EcoflowAuthenticationException $exception) {
            $this->error($exception->getMessage());

            if ($exception->apiCode !== null) {
                $this->line("API code: {$exception->apiCode}");
            }

            return self::FAILURE;
        }

        $this->info("Quota retrieved for device [{$result->serialNumber}].");

        if ($result->quotas === []) {
            $this->warn('No quota values were returned for this device.');

            return self::SUCCESS;
        }

        $this->table(
            ['Quota', 'Value'],
            collect($result->quotas)
                ->map(fn (string|int|float $value, string $key): array => [$key, (string) $value])
                ->values()
                ->all(),
        );

        return self::SUCCESS;
    }
}
