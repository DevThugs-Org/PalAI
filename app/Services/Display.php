<?php

namespace App\Services;

use App\Domain\Farming\Enums\FarmStatus;
use Carbon\CarbonInterface;

/** Formats stored values for administrator pages without floating-point money. */
class Display
{
    public static function peso(?int $centavos): string
    {
        if ($centavos === null) {
            return '—';
        }

        return '₱'.preg_replace('/\B(?=(\d{3})+(?!\d))/', ',', (string) intdiv($centavos, 100)).'.'.sprintf('%02d', $centavos % 100);
    }

    public static function kg(float|int|string|null $value): string
    {
        return rtrim(rtrim(number_format((float) $value, 4), '0'), '.').' kg';
    }

    public static function ha(float|int|string|null $value): string
    {
        return number_format((float) $value, 2).' ha';
    }

    /** Turns a "2027-01" key into a readable month and leaves years unchanged. */
    public static function month(string $key): string
    {
        return strlen($key) === 7 ? __('admin.months.'.substr($key, 5)).' '.substr($key, 0, 4) : $key;
    }

    /** Shows stored +639 mobile numbers in the familiar local form. */
    public static function phone(string $phone): string
    {
        return preg_match('/^\+63(9\d{2})(\d{3})(\d{4})$/', $phone, $part) ? "0$part[1] $part[2] $part[3]" : $phone;
    }

    public static function initials(string $name): string
    {
        return collect(preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY))->take(2)
            ->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode('');
    }

    /** Ring chart items with one fixed color and icon per farm status. */
    public static function farmStatuses(array $counts): array
    {
        $looks = ['draft' => ['edit', 'slate'], 'submitted' => ['clock', 'blue'], 'verified' => ['check', 'green'], 'returned' => ['returned', 'gold']];

        return array_map(fn ($status) => ['label' => __('farming.'.$status->value), 'value' => $counts[$status->value] ?? 0,
            'icon' => $looks[$status->value][0], 'tone' => $looks[$status->value][1]], FarmStatus::cases());
    }

    /** Total for any harvest trend, plus the average and best month when it is charted by month. */
    public static function harvestStats(array $trend): array
    {
        $stats = [['icon' => 'total', 'label' => __('admin.total'), 'value' => self::kg(array_sum($trend))]];
        if ($trend && strlen((string) array_key_first($trend)) === 7) {
            $best = max($trend);
            $stats[] = ['icon' => 'average', 'label' => __('admin.average'), 'value' => number_format(array_sum($trend) / count($trend)).' kg'];
            $stats[] = ['icon' => 'best', 'label' => __('admin.best'), 'value' => self::month((string) array_search($best, $trend)), 'note' => number_format($best).' kg'];
        }

        return $stats;
    }

    /** Opening and closing days both count as open. */
    public static function programTiming(CarbonInterface $opens, CarbonInterface $closes, CarbonInterface $today): string
    {
        $days = fn (CarbonInterface $from, CarbonInterface $to) => (int) $from->copy()->startOfDay()->diffInDays($to->copy()->startOfDay());

        return match (true) {
            $opens->gt($today) => trans_choice('admin.opens_in', $days($today, $opens)),
            $closes->lt($today) => trans_choice('admin.closed_ago', $days($closes, $today)),
            default => trans_choice('admin.closes_in', $days($today, $closes)),
        };
    }
}
