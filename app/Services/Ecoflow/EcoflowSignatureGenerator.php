<?php

namespace App\Services\Ecoflow;

class EcoflowSignatureGenerator
{
    /**
     * @param  array<string, mixed>  $parameters
     */
    public function generate(
        string $accessKey,
        string $secretKey,
        string $nonce,
        string $timestamp,
        array $parameters = [],
    ): string {
        $signString = $this->buildSignString($accessKey, $nonce, $timestamp, $parameters);

        return hash_hmac('sha256', $signString, $secretKey);
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    public function buildSignString(
        string $accessKey,
        string $nonce,
        string $timestamp,
        array $parameters = [],
    ): string {
        $flattened = $this->flattenParameters($parameters);

        ksort($flattened, SORT_STRING);

        $parts = [];

        foreach ($flattened as $key => $value) {
            $parts[] = "{$key}={$value}";
        }

        $parts[] = "accessKey={$accessKey}";
        $parts[] = "nonce={$nonce}";
        $parts[] = "timestamp={$timestamp}";

        return implode('&', $parts);
    }

    /**
     * @param  array<string, mixed>  $parameters
     * @return array<string, string|int|float|bool>
     */
    public function flattenParameters(array $parameters, string $prefix = ''): array
    {
        $flattened = [];

        foreach ($parameters as $key => $value) {
            $fullKey = $prefix === '' ? (string) $key : "{$prefix}.{$key}";

            if (is_array($value)) {
                if (array_is_list($value)) {
                    foreach ($value as $index => $item) {
                        $indexedKey = "{$fullKey}[{$index}]";

                        if (is_array($item)) {
                            $flattened = array_merge($flattened, $this->flattenNestedFields($item, $indexedKey));
                        } else {
                            $flattened[$indexedKey] = $item;
                        }
                    }
                } else {
                    $flattened = array_merge($flattened, $this->flattenParameters($value, $fullKey));
                }
            } else {
                $flattened[$fullKey] = $value;
            }
        }

        return $flattened;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, string|int|float|bool>
     */
    private function flattenNestedFields(array $data, string $prefix): array
    {
        $flattened = [];

        foreach ($data as $key => $value) {
            $fullKey = "{$prefix}.{$key}";

            if (is_array($value)) {
                if (array_is_list($value)) {
                    foreach ($value as $index => $item) {
                        $indexedKey = "{$fullKey}[{$index}]";

                        if (is_array($item)) {
                            $flattened = array_merge($flattened, $this->flattenNestedFields($item, $indexedKey));
                        } else {
                            $flattened[$indexedKey] = $item;
                        }
                    }
                } else {
                    $flattened = array_merge($flattened, $this->flattenParameters($value, $fullKey));
                }
            } else {
                $flattened[$fullKey] = $value;
            }
        }

        return $flattened;
    }
}
