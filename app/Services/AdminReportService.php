<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminReportService
{
    private const COLUMNS = [
        'production' => ['farmers', 'farms', 'area', 'harvest', 'expenses'],
        'assistance' => ['submitted', 'under_review', 'approved', 'rejected', 'total'],
        'losses' => ['farmers', 'reports', 'verified_reports', 'claimed', 'verified'],
        'membership' => ['active', 'pending', 'officers'],
    ];

    private const MONEY = ['expenses', 'claimed', 'verified'];

    public function __construct(private AgriculturalMonitoringService $monitoring, private AuditLogService $audit) {}

    public function generate(array $filters): array
    {
        $type = $filters['type'];
        $columns = ['label', ...self::COLUMNS[$type]];
        $rows = match ($type) {
            'production' => $this->monitoring->productionRows($filters, Carbon::parse($filters['from']), Carbon::parse($filters['to'])),
            'losses' => $this->losses($filters),
            'assistance' => $this->assistance($filters),
            'membership' => $this->membership($filters),
        };
        $totals = ['label' => __('admin.columns.total')] + array_fill_keys(self::COLUMNS[$type], 0);
        foreach ($rows as $index => $source) {
            $row = ['label' => $source['label'] ?? ($source['municipality'] === '' ? __('common.unknown') : $source['municipality'].', '.$source['province'])];
            foreach (self::COLUMNS[$type] as $key) {
                $row[$key] = in_array($key, ['area', 'harvest'], true) ? round($source[$key], 4) : (int) $source[$key];
                $totals[$key] += $row[$key];
            }
            $rows[$index] = $row;
        }
        foreach (['area', 'harvest'] as $key) {
            if (isset($totals[$key])) {
                $totals[$key] = round($totals[$key], 4);
            }
        }

        // Never pass suppressed measurements or recoverable totals to a renderer.
        $sensitive = match ($type) {
            'production' => ['harvest', 'expenses'],
            'losses' => ['claimed', 'verified'],
            default => [],
        };
        foreach ($rows as $index => $row) {
            if ($sensitive && $row['farmers'] < 3) {
                foreach ($sensitive as $key) {
                    $rows[$index][$key] = $totals[$key] = __('admin.withheld');
                }
            }
        }
        if (! $rows) {
            $totals = null;
        }

        return compact('type', 'columns', 'rows', 'totals', 'filters') + ['generated_at' => now()];
    }

    private function assistance(array $filters): array
    {
        $applications = DB::table('assistance_applications')
            ->whereIn('status', ['submitted', 'under_review', 'approved', 'rejected'])
            ->where('submitted_at', '>=', $filters['from'])
            ->where('submitted_at', '<', Carbon::parse($filters['to'])->addDay()->toDateString());
        $query = DB::table('assistance_programs as p')->leftJoinSub($applications, 'c', 'c.assistance_program_id', '=', 'p.id')
            ->groupBy('p.id', 'p.name')->orderBy('p.name')->orderBy('p.id')
            ->selectRaw('p.name as label,count(c.id) as total');
        foreach (['submitted', 'under_review', 'approved', 'rejected'] as $status) {
            $query->selectRaw("sum(case when c.status=? then 1 else 0 end) as $status", [$status]);
        }

        return $query->get()->map(fn ($row) => (array) $row)->all();
    }

    private function membership(array $filters): array
    {
        return DB::table('associations as a')->leftJoin('association_members as m', 'm.association_id', '=', 'a.id')
            ->when(isset($filters['province']), fn ($q) => $q->where('a.province', $filters['province']))
            ->when(isset($filters['municipality']), fn ($q) => $q->where('a.municipality', $filters['municipality']))
            ->groupBy('a.id', 'a.name', 'a.municipality', 'a.province')->orderBy('a.name')->orderBy('a.id')
            ->selectRaw("a.name,a.municipality,a.province,
                sum(case when m.position='member' and m.status='active' then 1 else 0 end) as active,
                sum(case when m.position='member' and m.status='pending' then 1 else 0 end) as pending,
                sum(case when m.position='officer' and m.status='active' then 1 else 0 end) as officers")
            ->get()->map(fn ($r) => ['label' => "$r->name · $r->municipality, $r->province"] + (array) $r)->all();
    }

    private function losses(array $filters): array
    {
        $groups = DB::table('income_loss_reports as r')
            ->leftJoinSub($this->monitoring->memberships(), 'm', 'm.user_id', '=', 'r.user_id')
            ->leftJoin('associations as a', 'a.id', '=', 'm.association_id')
            ->when(isset($filters['province']), fn ($q) => $q->where('a.province', $filters['province']))
            ->when(isset($filters['municipality']), fn ($q) => $q->where('a.municipality', $filters['municipality']))
            ->where('r.status', '!=', 'draft')->where('r.occurred_on', '>=', $filters['from'])
            ->where('r.occurred_on', '<', Carbon::parse($filters['to'])->addDay()->toDateString())
            ->groupBy('a.id', 'a.province', 'a.municipality')->orderBy('a.id')
            ->selectRaw("a.id,a.province,a.municipality,count(distinct r.user_id) as farmers,count(*) as reports,
                sum(case when r.status='verified' then 1 else 0 end) as verified_reports,
                sum(r.claimed_centavos) as claimed,
                sum(case when r.status='verified' then r.verified_centavos else 0 end) as verified")->get();
        $rows = [];
        foreach ($groups as $group) {
            $province = trim($group->province ?? '');
            $municipality = trim($group->municipality ?? '');
            $key = $group->id === null ? 'unassigned' : mb_strtolower($province."\0".$municipality);
            $rows[$key] ??= compact('province', 'municipality') + array_fill_keys(self::COLUMNS['losses'], 0);
            foreach (self::COLUMNS['losses'] as $field) {
                $rows[$key][$field] += (int) $group->$field;
            }
        }
        ksort($rows);

        return array_values($rows);
    }

    public function format(string $key, mixed $value, bool $csv = false): string
    {
        if (is_string($value)) {
            return $value;
        }
        if (in_array($key, self::MONEY, true)) {
            $whole = (string) intdiv($value, 100);
            if (! $csv) {
                $whole = '₱'.preg_replace('/\B(?=(\d{3})+(?!\d))/', ',', $whole);
            }

            return $whole.'.'.sprintf('%02d', $value % 100);
        }
        $digits = in_array($key, ['area', 'harvest'], true) ? 4 : 0;
        $text = number_format($value, $digits, '.', $csv ? '' : ',');

        return $digits ? rtrim(rtrim($text, '0'), '.') : $text;
    }

    private function safeText(string $text): string
    {
        return preg_match('/^[\s\p{Z}]*[=+@\-\t\r]/u', $text) ? "'".$text : $text;
    }

    public function export(array $report, int $actor): StreamedResponse
    {
        $filters = $report['filters'];
        $period = array_intersect_key($filters, array_flip(['from', 'to']));
        $filename = 'palai-'.$report['type'].'-'.($period ? $period['from'].'-to-'.$period['to'] : $report['generated_at']->toDateString()).'.csv';
        $this->audit->record('ReportExported', $actor, $actor, ['type' => $report['type'], 'filters' => $filters]);

        return response()->streamDownload(function () use ($report, $period) {
            $out = fopen('php://output', 'wb');
            fwrite($out, "\xEF\xBB\xBF");
            $headers = $report['columns'];
            $headers[0] = match ($report['type']) {
                'membership' => 'association','assistance' => 'program',default => 'municipality',
            };
            fputcsv($out, [...$headers, ...array_keys($period)], ',', '"', '');
            $rows = $report['rows'];
            if ($report['totals']) {
                $rows[] = $report['totals'];
            }
            foreach ($rows as $row) {
                $cells = [];
                foreach ($row as $key => $value) {
                    $text = $this->format($key, $value, true);
                    $cells[] = is_string($value) ? $this->safeText($text) : $text;
                }
                fputcsv($out, [...$cells, ...array_values($period)], ',', '"', '');
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'no-store, private']);
    }
}
