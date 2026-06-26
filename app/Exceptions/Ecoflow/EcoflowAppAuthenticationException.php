<?php

namespace App\Exceptions\Ecoflow;

use Exception;

class EcoflowAppAuthenticationException extends Exception
{
    /**
     * @param  array<string, mixed>|null  $response
     */
    public function __construct(
        string $message,
        public readonly ?string $apiCode = null,
        public readonly ?array $response = null,
    ) {
        parent::__construct($message);
    }
}
