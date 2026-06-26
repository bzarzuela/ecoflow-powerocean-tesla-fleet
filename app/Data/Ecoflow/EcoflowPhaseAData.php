<?php

namespace App\Data\Ecoflow;

readonly class EcoflowPhaseAData
{
    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            vol: (float) ($data['vol'] ?? 0),
            amp: (float) ($data['amp'] ?? 0),
            actPwr: (float) ($data['actPwr'] ?? 0),
            reactPwr: (float) ($data['reactPwr'] ?? 0),
            apparentPwr: (float) ($data['apparentPwr'] ?? 0),
        );
    }

    public function __construct(
        public float $vol,
        public float $amp,
        public float $actPwr,
        public float $reactPwr,
        public float $apparentPwr,
    ) {}
}
