<?php

namespace App\Services\Ecoflow\App;

use App\Data\Ecoflow\App\EcoflowAppSession;
use App\Data\Ecoflow\App\EcoflowMqttCredentials;
use App\Exceptions\Ecoflow\EcoflowAppAuthenticationException;
use Illuminate\Support\Facades\Http;

class EcoflowAppAuthService
{
    public function login(?string $email = null, ?string $password = null): EcoflowAppSession
    {
        $email = $email ?? (string) config('services.ecoflow_app.email');
        $password = $password ?? (string) config('services.ecoflow_app.password');

        if ($email === '' || $password === '') {
            throw new EcoflowAppAuthenticationException('Ecoflow app credentials are not configured.');
        }

        $response = Http::ecoflowApp()->post('/auth/login', [
            'email' => $email,
            'password' => base64_encode($password),
            'scene' => 'IOT_APP',
            'userType' => 'ECOFLOW',
        ])->throw()->json();

        $this->assertSuccessfulResponse($response, 'Ecoflow app login failed.');

        $userData = $response['data'] ?? [];
        $token = (string) ($userData['token'] ?? '');
        $userId = (string) ($userData['user']['userId'] ?? '');

        if ($token === '' || $userId === '') {
            throw new EcoflowAppAuthenticationException(
                'Ecoflow app login response did not include a token or user id.',
                response: $response,
            );
        }

        return new EcoflowAppSession(token: $token, userId: $userId);
    }

    public function getMqttCredentials(?string $token = null): EcoflowMqttCredentials
    {
        $token = $token ?? throw new EcoflowAppAuthenticationException('An Ecoflow app token is required.');

        $response = Http::ecoflowApp()
            ->withToken($token)
            ->get('/iot-auth/app/certification')
            ->throw()
            ->json();

        $this->assertSuccessfulResponse($response, 'Failed to retrieve Ecoflow MQTT credentials.');

        $cert = $response['data'] ?? [];
        $account = (string) ($cert['certificateAccount'] ?? '');
        $password = (string) ($cert['certificatePassword'] ?? '');

        if ($account === '' || $password === '') {
            throw new EcoflowAppAuthenticationException(
                'Ecoflow MQTT credentials were not returned.',
                response: $response,
            );
        }

        return new EcoflowMqttCredentials(
            certificateAccount: $account,
            certificatePassword: $password,
            host: (string) ($cert['url'] ?? config('services.ecoflow_app.mqtt_host')),
            port: (int) ($cert['port'] ?? config('services.ecoflow_app.mqtt_port')),
            protocol: (string) ($cert['protocol'] ?? 'mqtts'),
        );
    }

    /**
     * @param  array<string, mixed>  $response
     */
    private function assertSuccessfulResponse(array $response, string $defaultMessage): void
    {
        $code = (string) ($response['code'] ?? '');

        if ($code !== '0') {
            throw new EcoflowAppAuthenticationException(
                $response['message'] ?? $defaultMessage,
                apiCode: $code !== '' ? $code : null,
                response: $response,
            );
        }
    }
}
