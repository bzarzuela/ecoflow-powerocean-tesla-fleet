<?php

namespace App\Console\Commands\Ecoflow;

use App\Exceptions\Ecoflow\EcoflowAuthenticationException;
use App\Services\Ecoflow\EcoflowAuthService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('ecoflow:test-auth
    {--access-key= : The Ecoflow API access key}
    {--secret-key= : The Ecoflow API secret key}
    {--host= : Override the Ecoflow API host}
')]
#[Description('Test Ecoflow API authentication with the provided credentials')]
class TestAuthenticationCommand extends Command
{
    public function handle(EcoflowAuthService $authService): int
    {
        $accessKey = (string) $this->option('access-key');
        $secretKey = (string) $this->option('secret-key');

        if ($accessKey === '' || $secretKey === '') {
            $this->error('Both --access-key and --secret-key are required.');

            return self::FAILURE;
        }

        $host = $this->option('host');

        if (is_string($host) && $host !== '') {
            config(['services.ecoflow.host' => $host]);
        }

        try {
            $result = $authService->authenticate($accessKey, $secretKey);
        } catch (EcoflowAuthenticationException $exception) {
            $this->error($exception->getMessage());

            if ($exception->apiCode !== null) {
                $this->line("API code: {$exception->apiCode}");
            }

            return self::FAILURE;
        }

        $this->info('Authentication successful.');

        if ($result->devices === []) {
            $this->warn('No devices are bound to this account.');

            return self::SUCCESS;
        }

        $this->table(
            ['Serial Number', 'Device Name', 'Online'],
            collect($result->devices)->map(fn (array $device): array => [
                $device['sn'] ?? '-',
                $device['deviceName'] ?? '-',
                isset($device['online']) ? ($device['online'] ? 'Yes' : 'No') : '-',
            ])->all(),
        );

        return self::SUCCESS;
    }
}
