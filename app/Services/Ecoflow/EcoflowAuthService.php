<?php

namespace App\Services\Ecoflow;

use App\Data\Ecoflow\EcoflowAuthResult;
use App\Data\Ecoflow\EcoflowDeviceQuotaResult;
use App\Data\Ecoflow\EcoflowPhaseAData;
use App\Data\Ecoflow\EcoflowPhaseADataResult;
use App\Exceptions\Ecoflow\EcoflowAuthenticationException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

class EcoflowAuthService
{
    public function __construct(
        private EcoflowSignatureGenerator $signatureGenerator,
    ) {}

    public function authenticate(?string $accessKey = null, ?string $secretKey = null): EcoflowAuthResult
    {
        $response = $this->signedRequest(
            method: 'GET',
            path: '/iot-open/sign/device/list',
            accessKey: $accessKey,
            secretKey: $secretKey,
        );

        $this->assertSuccessfulResponse($response, 'Ecoflow authentication failed.');

        return new EcoflowAuthResult(
            devices: $response['data'] ?? [],
            response: $response,
        );
    }

    public function getAllQuota(
        string $serialNumber,
        ?string $accessKey = null,
        ?string $secretKey = null,
    ): EcoflowDeviceQuotaResult {
        $response = $this->signedRequest(
            method: 'GET',
            path: '/iot-open/sign/device/quota/all',
            query: ['sn' => $serialNumber],
            accessKey: $accessKey,
            secretKey: $secretKey,
        );

        $this->assertSuccessfulResponse($response, 'Failed to retrieve Ecoflow device quota.');

        return new EcoflowDeviceQuotaResult(
            serialNumber: $serialNumber,
            quotas: $response['data'] ?? [],
            response: $response,
        );
    }

    public function getPhaseAData(
        string $serialNumber,
        ?string $accessKey = null,
        ?string $secretKey = null,
    ): EcoflowPhaseADataResult {
        $response = $this->signedRequest(
            method: 'POST',
            path: '/iot-open/sign/device/quota',
            body: [
                'sn' => $serialNumber,
                'params' => [
                    'quotas' => ['pcsAPhase'],
                ],
            ],
            accessKey: $accessKey,
            secretKey: $secretKey,
        );

        $this->assertSuccessfulResponse($response, 'Failed to retrieve Ecoflow Phase A data.');

        $phaseAData = $response['data']['pcsAPhase'] ?? null;

        if (! is_array($phaseAData)) {
            throw new EcoflowAuthenticationException(
                'Phase A data was not returned for this device.',
                response: $response,
            );
        }

        return new EcoflowPhaseADataResult(
            serialNumber: $serialNumber,
            phaseA: EcoflowPhaseAData::fromArray($phaseAData),
            response: $response,
        );
    }

    /**
     * @param  array<string, mixed>  $response
     */
    private function assertSuccessfulResponse(array $response, string $defaultMessage): void
    {
        if (($response['code'] ?? null) !== '0') {
            throw new EcoflowAuthenticationException(
                $response['message'] ?? $defaultMessage,
                apiCode: $response['code'] ?? null,
                response: $response,
            );
        }
    }

    /**
     * @param  array<string, mixed>  $query
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     *
     * @throws EcoflowAuthenticationException
     * @throws RequestException
     */
    private function signedRequest(
        string $method,
        string $path,
        array $query = [],
        array $body = [],
        ?string $accessKey = null,
        ?string $secretKey = null,
    ): array {
        $accessKey = $accessKey ?? (string) config('services.ecoflow.access_key');
        $secretKey = $secretKey ?? (string) config('services.ecoflow.secret_key');

        if ($accessKey === '' || $secretKey === '') {
            throw new EcoflowAuthenticationException('Ecoflow API credentials are not configured.');
        }

        $nonce = (string) random_int(100000, 999999);
        $timestamp = (string) (int) (microtime(true) * 1000);

        $parameters = $this->resolveSignParameters($method, $query, $body);
        $sign = $this->signatureGenerator->generate($accessKey, $secretKey, $nonce, $timestamp, $parameters);

        $headers = [
            'accessKey' => $accessKey,
            'nonce' => $nonce,
            'timestamp' => $timestamp,
            'sign' => $sign,
        ];

        $request = Http::ecoflow()->withHeaders($headers);

        if ($body !== []) {
            $request = $request->withHeaders([
                'Content-Type' => 'application/json;charset=UTF-8',
            ]);
        }

        $response = match (strtoupper($method)) {
            'GET' => $request->get($path, $query),
            'POST' => $request->post($path, $body),
            'PUT' => $request->put($path, $body),
            default => throw new EcoflowAuthenticationException("Unsupported HTTP method [{$method}]."),
        };

        return $response->throw()->json();
    }

    /**
     * @param  array<string, mixed>  $query
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     */
    private function resolveSignParameters(string $method, array $query, array $body): array
    {
        if ($body !== []) {
            return $body;
        }

        return $query;
    }
}
