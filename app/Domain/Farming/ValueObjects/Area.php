<?php

namespace App\Domain\Farming\ValueObjects;

final readonly class Area
{
    public int $units;

    public function __construct(string $hectares)
    {
        if (! preg_match('/^\d{1,8}(\.\d{1,4})?$/D', $hectares)) {
            throw new \InvalidArgumentException;
        }
        $this->units = (int) str_pad(str_replace('.', '', $hectares), strlen(explode('.', $hectares)[0]) + 4, '0');
        if (! $this->units) {
            throw new \InvalidArgumentException;
        }
    }
}
