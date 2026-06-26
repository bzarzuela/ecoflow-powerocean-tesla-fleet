<?php

namespace App\Data\Ecoflow\App;

readonly class EcoflowAppSession
{
    public function __construct(
        public string $token,
        public string $userId,
    ) {}
}
