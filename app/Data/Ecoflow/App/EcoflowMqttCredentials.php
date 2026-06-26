<?php

namespace App\Data\Ecoflow\App;

readonly class EcoflowMqttCredentials
{
    public function __construct(
        public string $certificateAccount,
        public string $certificatePassword,
        public string $host,
        public int $port,
        public string $protocol,
    ) {}
}
