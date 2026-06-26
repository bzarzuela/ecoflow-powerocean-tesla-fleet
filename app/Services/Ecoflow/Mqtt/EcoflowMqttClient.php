<?php

namespace App\Services\Ecoflow\Mqtt;

use App\Contracts\Ecoflow\EcoflowMqttClient as EcoflowMqttClientContract;
use App\Data\Ecoflow\App\EcoflowMqttCredentials;
use App\Data\Ecoflow\Mqtt\EcoflowDecodedMqttPayload;
use App\Exceptions\Ecoflow\EcoflowAppAuthenticationException;
use PhpMqtt\Client\ConnectionSettings;
use PhpMqtt\Client\MqttClient;
use Ramsey\Uuid\Uuid;

class EcoflowMqttClient implements EcoflowMqttClientContract
{
    public function __construct(
        private EcoflowProtobufDecoder $decoder,
    ) {}

    public function fetchTelemetry(
        EcoflowMqttCredentials $credentials,
        string $userId,
        string $serialNumber,
        int $timeoutSeconds,
    ): ?EcoflowDecodedMqttPayload {
        $serialNumber = strtoupper($serialNumber);
        $clientId = $this->buildClientId($userId, $serialNumber);
        $host = $credentials->host !== '' ? $credentials->host : (string) config('services.ecoflow_app.mqtt_host');
        $port = $credentials->port > 0 ? $credentials->port : (int) config('services.ecoflow_app.mqtt_port');

        $client = new MqttClient($host, $port, $clientId, MqttClient::MQTT_3_1_1);

        $connectionSettings = (new ConnectionSettings)
            ->setUsername($credentials->certificateAccount)
            ->setPassword($credentials->certificatePassword)
            ->setUseTls(true)
            ->setTlsVerifyPeer(false)
            ->setTlsVerifyPeerName(false)
            ->setKeepAliveInterval(60);

        $decodedPayload = null;
        $propertyTopic = '/app/device/property/'.$serialNumber;

        try {
            $client->connect($connectionSettings, true);

            $client->subscribe($propertyTopic, function (string $topic, string $message) use (&$decodedPayload, $client): void {
                $payload = $this->decoder->decode($message);

                if ($payload->hasTelemetry()) {
                    $decodedPayload = $payload;
                    $client->interrupt();
                }
            }, MqttClient::QOS_AT_LEAST_ONCE);

            $getTopic = '/app/'.$userId.'/'.$serialNumber.'/thing/property/get';
            $getPayload = json_encode([
                'version' => '1.0',
                'moduleType' => 0,
                'operateType' => 'get',
                'params' => new \stdClass,
            ], JSON_THROW_ON_ERROR);

            $client->publish($getTopic, $getPayload, MqttClient::QOS_AT_LEAST_ONCE);

            $client->loop(true, true, $timeoutSeconds);
        } catch (\Throwable $exception) {
            $message = $exception->getMessage();

            if (str_contains($message, 'invalid QoS values')) {
                $message .= ' The broker may have rejected the subscription — verify the serial number and that app 2FA is disabled.';
            }

            throw new EcoflowAppAuthenticationException(
                'Failed to fetch Ecoflow MQTT telemetry: '.$message,
            );
        } finally {
            if ($client->isConnected()) {
                $client->disconnect();
            }
        }

        return $decodedPayload;
    }

    private function buildClientId(string $userId, string $serialNumber): string
    {
        $stableUuid = Uuid::uuid5(Uuid::NAMESPACE_DNS, 'ha-ecoflow-'.$serialNumber);

        return 'ANDROID_'.$stableUuid->toString().'_'.$userId;
    }
}
