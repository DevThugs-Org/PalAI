<?php

namespace App\Domain\Farming\ValueObjects;

final readonly class Money
{
    public function __construct(public int $centavos)
    {
        if ($centavos <= 0) {
            throw new \InvalidArgumentException;
        }
    }

    public static function pesos(string $amount): self
    {
        if (! preg_match('/^(\d{1,10})(?:\.(\d{1,2}))?$/D', $amount, $parts)) {
            throw new \InvalidArgumentException;
        }

        return new self((int) $parts[1] * 100 + (int) str_pad($parts[2] ?? '', 2, '0'));
    }

    public function formatted(): string
    {
        return intdiv($this->centavos, 100).'.'.sprintf('%02d', $this->centavos % 100);
    }
}
