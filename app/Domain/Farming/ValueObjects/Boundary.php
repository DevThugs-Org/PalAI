<?php

namespace App\Domain\Farming\ValueObjects;

final readonly class Boundary
{
    public array $points;

    public function __construct(array $geo)
    {
        $ring = $geo['coordinates'][0] ?? null;
        if (($geo['type'] ?? null) !== 'Polygon' || ! is_array($geo['coordinates'] ?? null) || count($geo['coordinates']) !== 1 || ! is_array($ring) || ! array_is_list($ring) || count($ring) < 4 || count($ring) > 201 || $ring[0] != end($ring)) {
            throw new \InvalidArgumentException;
        }
        foreach ($ring as $p) {
            if (! is_array($p) || ! array_is_list($p) || count($p) !== 2) {
                throw new \InvalidArgumentException;
            }
            foreach ($p as $i => $v) {
                if ((! is_float($v) && ! is_int($v)) || ! is_finite($v) || abs($v) > ($i ? 90 : 180)) {
                    throw new \InvalidArgumentException;
                }
            }
        }
        $this->points = $ring;
        foreach ($this->edges() as $i => [$a,$b]) {
            if ($a == $b) {
                throw new \InvalidArgumentException;
            }
            foreach ($this->edges() as $j => [$c,$d]) {
                if ($j <= $i + 1 || ($i === 0 && $j === count($ring) - 2)) {
                    continue;
                }
                if (self::intersects($a, $b, $c, $d)) {
                    throw new \InvalidArgumentException;
                }
            }
        }
        if ($this->areaHa() <= 0) {
            throw new \InvalidArgumentException;
        }
    }

    public function edges(): iterable
    {
        for ($i = 1; $i < count($this->points); $i++) {
            yield [$this->points[$i - 1], $this->points[$i]];
        }
    }

    private static function side($a, $b, $c)
    {
        return ($b[0] - $a[0]) * ($c[1] - $a[1]) - ($c[0] - $a[0]) * ($b[1] - $a[1]);
    }

    public static function intersects($a, $b, $c, $d, bool $strict = false): bool
    {
        foreach ([0, 1] as $k) {
            if (max(min($a[$k], $b[$k]), min($c[$k], $d[$k])) > min(max($a[$k], $b[$k]), max($c[$k], $d[$k]))) {
                return false;
            }
        }
        $x = self::side($a, $b, $c) * self::side($a, $b, $d);
        $y = self::side($c, $d, $a) * self::side($c, $d, $b);

        return $strict ? $x < 0 && $y < 0 : $x <= 0 && $y <= 0;
    }

    public function areaHa(): float
    {
        $sum = 0;
        foreach ($this->edges() as [$a,$b]) {
            $sum += deg2rad($b[0] - $a[0]) * (sin(deg2rad($a[1])) + sin(deg2rad($b[1])));
        }

        return abs($sum) * 6371008.8 ** 2 / 20000;
    }

    public function covers(array $p): bool
    {
        $inside = false;
        foreach ($this->edges() as [$a,$b]) {
            if (self::intersects($a, $b, $p, $p)) {
                return true;
            }
            if (($a[1] > $p[1]) !== ($b[1] > $p[1]) && $p[0] < ($b[0] - $a[0]) * ($p[1] - $a[1]) / ($b[1] - $a[1]) + $a[0]) {
                $inside = ! $inside;
            }
        }

        return $inside;
    }
}
