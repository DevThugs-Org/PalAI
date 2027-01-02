<?php

namespace App\Services;

use Carbon\CarbonInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class AgriculturalMonitoringService
{
    public function memberships(): Builder
    {
        return DB::table('association_members')->where('status', 'active')->where('position', 'member')
            ->groupBy('user_id')->selectRaw('user_id, min(association_id) as association_id');
    }

    private function farms(array $filters): Builder
    {
        $query = DB::table('farms as f')
            ->leftJoinSub($this->memberships(), 'm', 'm.user_id', '=', 'f.user_id')
            ->leftJoin('associations as a', 'a.id', '=', 'm.association_id');
        foreach (['association' => 'a.id', 'province' => 'a.province', 'municipality' => 'a.municipality', 'farm_status' => 'f.status'] as $field => $column) {
            if (isset($filters[$field])) {
                $query->where($column, $filters[$field]);
            }
        }

        return $query->when($filters['unassigned'] ?? false, fn ($q) => $q->whereNull('a.id'));
    }

    private function seasons(array $filters): Builder
    {
        return $this->farms($filters)->join('farm_plots as p', 'p.farm_id', '=', 'f.id')
            ->join('crop_seasons as s', 's.farm_plot_id', '=', 'p.id');
    }

    public function currentStatus(array $filters): array
    {
        $scope = $this->farms($filters);
        $totals = (clone $scope)->selectRaw("count(distinct f.user_id) as farmers, count(*) as farms,
            sum(f.area_ha) as area, sum(case when f.status = 'verified' then f.area_ha else 0 end) as verified")->first();
        $statuses = (clone $scope)->groupBy('f.status')->selectRaw('f.status, count(*) as total')->pluck('total', 'status');
        $active = $this->activePlots($scope)->sum('p.area_ha');

        return ['farmers' => $totals->farmers, 'farms' => $totals->farms, 'statuses' => $statuses->all(),
            'area' => (float) $totals->area, 'verified' => (float) $totals->verified, 'active' => (float) $active];
    }

    private function period(Builder $query, string $column, CarbonInterface $from, CarbonInterface $to): Builder
    {
        return $query->where($column, '>=', $from->toDateString())
            ->where($column, '<', $to->copy()->addDay()->toDateString());
    }

    public function harvestByMonth(array $filters, CarbonInterface $from, CarbonInterface $to): array
    {
        $query = $this->seasons($filters)->join('harvests as h', 'h.crop_season_id', '=', 's.id');
        $daily = $this->period($query, 'h.harvested_on', $from, $to)
            ->groupBy('h.harvested_on')->selectRaw('h.harvested_on, sum(h.quantity_kg) as kg')->get();
        $months = [];
        for ($month = $from->toImmutable()->startOfMonth(); $month <= $to; $month = $month->addMonth()) {
            $months[$month->format('Y-m')] = 0;
        }
        foreach ($daily as $day) {
            $key = substr($day->harvested_on, 0, 7);
            $months[$key] = round($months[$key] + $day->kg, 4);
        }

        return $months;
    }

    public function lossesByCause(array $filters, CarbonInterface $from, CarbonInterface $to): array
    {
        $query = $this->seasons($filters)->join('income_loss_reports as r', 'r.crop_season_id', '=', 's.id')
            ->where('r.status', '!=', 'draft');

        return $this->period($query, 'r.occurred_on', $from, $to)
            ->groupBy('r.cause')->selectRaw('r.cause, count(*) as total')
            ->orderByDesc('total')->orderBy('r.cause')->pluck('total', 'cause')->all();
    }

    private function activePlots(Builder $scope): Builder
    {
        return $scope->join('farm_plots as p', 'p.farm_id', '=', 'f.id')
            ->whereExists(fn ($q) => $q->selectRaw('1')->from('crop_seasons as s')
                ->whereColumn('s.farm_plot_id', 'p.id')->where('s.status', 'active'));
    }

    public function activeVarieties(array $filters): array
    {
        return $this->seasons($filters)->where('s.status', 'active')
            ->groupBy('s.variety')->selectRaw('s.variety,count(*) as total')
            ->orderByDesc('total')->orderBy('s.variety')->pluck('total', 'variety')->all();
    }

    public function farmList(array $filters)
    {
        return $this->farms($filters)->join('users as u', 'u.id', '=', 'f.user_id')
            ->select(['f.id', 'f.user_id', 'f.name', 'f.status', 'f.area_ha', 'u.name as farmer', 'a.name as association'])
            ->orderBy('f.name')->orderBy('f.id')->paginate(25)->withQueryString();
    }

    private function yieldPerHectare(array $filters, CarbonInterface $from, CarbonInterface $to): ?float
    {
        // A season contributes its full harvest and its plot area once, based on its end date.
        $harvests = DB::table('harvests')->groupBy('crop_season_id')
            ->selectRaw('crop_season_id,sum(quantity_kg) as kg');
        $query = $this->seasons($filters)->where('s.status', 'harvested')
            ->joinSub($harvests, 'h', 'h.crop_season_id', '=', 's.id');
        $result = $this->period($query, 's.ended_on', $from, $to)
            ->selectRaw('sum(h.kg) as kg,sum(p.area_ha) as area')->first();

        return $result->area > 0 ? $result->kg / $result->area : null;
    }

    public function periodSummary(array $filters, CarbonInterface $from, CarbonInterface $to): array
    {
        $months = $this->harvestByMonth($filters, $from, $to);
        $trend = $months;
        if (count($months) > 24) {
            $trend = [];
            foreach ($months as $month => $kg) {
                $year = substr($month, 0, 4);
                $trend[$year] = round(($trend[$year] ?? 0) + $kg, 4);
            }
        }
        $expenses = $this->seasons($filters)->join('expenses as e', 'e.crop_season_id', '=', 's.id');
        $warnings = $this->seasons($filters)->join('disease_assessments as d', 'd.crop_season_id', '=', 's.id')
            ->join('advisories as adv', 'adv.disease_assessment_id', '=', 'd.id')
            ->where('d.status', 'completed')->where('adv.severity', 'warning');

        return [
            'harvest' => round(array_sum($months), 4),
            'trend' => $trend,
            'expenses' => (int) $this->period($expenses, 'e.spent_on', $from, $to)->sum('e.amount_centavos'),
            'yield' => $this->yieldPerHectare($filters, $from, $to),
            'warnings' => $this->period($warnings, 'd.completed_at', $from, $to)->distinct()->count('s.id'),
            'losses' => $this->lossesByCause($filters, $from, $to),
        ];
    }

    public function productionRows(array $filters, CarbonInterface $from, CarbonInterface $to): array
    {
        $farms = $this->farms($filters)->groupBy('a.id', 'a.province', 'a.municipality')
            ->selectRaw('a.id,a.province,a.municipality,count(distinct f.user_id) as farmers,count(*) as farms,sum(f.area_ha) as area')
            ->orderBy('a.id')->get();
        $active = $this->activePlots($this->farms($filters))->groupBy('a.id')
            ->selectRaw('coalesce(a.id,0) as id,sum(p.area_ha) as area')->pluck('area', 'id');

        $harvests = $this->period(DB::table('harvests'), 'harvested_on', $from, $to)
            ->groupBy('crop_season_id')->selectRaw('crop_season_id,sum(quantity_kg) as kg');
        $expenses = $this->period(DB::table('expenses'), 'spent_on', $from, $to)
            ->groupBy('crop_season_id')->selectRaw('crop_season_id,sum(amount_centavos) as cost');
        $production = $this->seasons($filters)
            ->leftJoinSub($harvests, 'h', 'h.crop_season_id', '=', 's.id')
            ->leftJoinSub($expenses, 'e', 'e.crop_season_id', '=', 's.id')
            ->groupBy('a.id')->selectRaw('coalesce(a.id,0) as id,sum(h.kg) as kg,sum(e.cost) as cost')->get()->keyBy('id');

        $rows = [];
        foreach ($farms as $farm) {
            // Farms without an active association share key 0.
            $id = $farm->id ?? 0;
            $province = trim($farm->province ?? '');
            $town = trim($farm->municipality ?? '');
            $key = $farm->id === null ? 'unassigned' : mb_strtolower($province."\0".$town);
            $rows[$key] ??= ['province' => $province, 'municipality' => $town, 'farmers' => 0, 'farms' => 0, 'area' => 0, 'active' => 0, 'harvest' => 0, 'expenses' => 0];
            $rows[$key]['farmers'] += $farm->farmers;
            $rows[$key]['farms'] += $farm->farms;
            $rows[$key]['area'] = round($rows[$key]['area'] + $farm->area, 4);
            $rows[$key]['active'] = round($rows[$key]['active'] + ($active[$id] ?? 0), 4);
            $rows[$key]['harvest'] = round($rows[$key]['harvest'] + ($production[$id]->kg ?? 0), 4);
            $rows[$key]['expenses'] += (int) ($production[$id]->cost ?? 0);
        }
        ksort($rows);

        return array_values($rows);
    }
}
