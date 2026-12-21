<?php

namespace App\Services;

use App\Domain\Farming\ValueObjects\Boundary;
use Illuminate\Validation\ValidationException;

class GeoService
{
    public function area(array $geo): float
    {
        return (new Boundary($geo))->areaHa();
    }

    public function contains(array $outer, array $inner): bool
    {
        $farm = new Boundary($outer);
        foreach ((new Boundary($inner))->edges() as [$a,$b]) {
            if (! $farm->covers($a) || ! $farm->covers([($a[0] + $b[0]) / 2, ($a[1] + $b[1]) / 2])) {
                return false;
            }
            foreach ($farm->edges() as [$c,$d]) {
                if (Boundary::intersects($a, $b, $c, $d, true)) {
                    return false;
                }
            }
        }

        return true;
    }

    public function check(?array $geo, iterable $plots): void
    {
        try {
            if ($geo !== null) {
                $this->area($geo);
            }
            foreach ($plots as $plot) {
                if ($plot === null) {
                    continue;
                }
                $this->area($plot);
                if ($geo !== null && ! $this->contains($geo, $plot)) {
                    throw new \InvalidArgumentException;
                }
            }
        } catch (\InvalidArgumentException) {
            throw ValidationException::withMessages(['boundary' => 'Use a closed GeoJSON polygon and keep plots inside the farm.']);
        }
    }
}
