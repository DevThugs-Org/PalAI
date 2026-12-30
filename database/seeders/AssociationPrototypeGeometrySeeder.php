<?php

namespace Database\Seeders;

use App\Models\Association;
use App\Models\Farm;
use App\Models\FarmPlot;
use App\Services\AssociationPortalService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Moves an existing Bukid Likha prototype onto the current illustrative field outlines.
 *
 * Only that association's simulated farms and plots change, all in one transaction. Crop
 * quantities and costs are scaled with plot area so yields per hectare stay the same.
 * Statuses, reviews, consent and dates are kept. Running it again changes nothing.
 */
class AssociationPrototypeGeometrySeeder extends Seeder
{
    public function run(): void
    {
        // Unlike additive demo seeders this rewrites existing geometry and financial history.
        if (getenv('PALAI_DEMO_UPDATE_GEOMETRY') !== '1') {
            throw new \LogicException('Existing synthetic data rewrite requires PALAI_DEMO_UPDATE_GEOMETRY=1. Back up the demo database first.');
        }
        $connection = DB::connection();
        $local = $connection->getDriverName() === 'sqlite' || in_array($connection->getConfig('host'), ['127.0.0.1', 'localhost', '::1'], true);
        if (! app()->environment(['local', 'testing']) || ! $local) {
            throw new \LogicException('Simulated records belong in a local development database only.');
        }
        $group = Association::where('name', AssociationPrototypeSeeder::ASSOCIATION)->first();
        if (! $group || ! AssociationPortalService::isPrototype($group)) {
            $this->command?->info('No Bukid Likha prototype workspace found. Nothing changed.');

            return;
        }

        $changed = DB::transaction(function () use ($group) {
            $farms = Farm::whereIn('user_id', $group->members()->where('position', 'member')->select('user_id'))
                ->whereHas('user', fn ($q) => $q->where('email', 'like', '%@bukidlikha.example.test'))
                ->whereIn('name', AssociationPrototypeSeeder::FARMS)->with('plots')->lockForUpdate()->get();
            $changed = $farms->filter(fn (Farm $farm) => $this->move($farm))->count();
            if ($changed) {
                $this->reprice($group, $farms);
            }

            return $changed;
        });
        $this->command?->info($changed ? "Updated {$changed} illustrative farm boundaries." : 'Field outlines are already current. Nothing changed.');
    }

    private function move(Farm $farm): bool
    {
        $field = AssociationPrototypeSeeder::field(array_search($farm->name, AssociationPrototypeSeeder::FARMS, true));
        if ($farm->boundary == $field['farm']['boundary']) {
            return false;
        }
        $plots = $farm->plots->keyBy('name');
        if ($plots->keys()->sort()->values()->all() !== array_column($field['plots'], 'name')) {
            $this->command?->warn("Skipped {$farm->name}: its plots were edited by hand.");

            return false;
        }
        $this->write($farm, $field['farm']);
        foreach ($field['plots'] as $data) {
            $plot = $plots[$data['name']];
            $ratio = $data['area_ha'] / $plot->area_ha;
            $this->write($plot, $data);
            $this->scale($plot, $ratio);
        }

        return true;
    }

    private function scale(FarmPlot $plot, float $ratio): void
    {
        foreach ($plot->seasons()->with('expenses', 'harvests', 'activities.inputs')->get() as $season) {
            $season->expenses->each(fn ($row) => $this->write($row, ['amount_centavos' => max(1000, (int) round($row->amount_centavos * $ratio / 1000) * 1000)]));
            $season->harvests->each(fn ($row) => $this->write($row, ['quantity_kg' => max(5, round($row->quantity_kg * $ratio / 5) * 5)]));
            $season->activities->flatMap->inputs->each(fn ($row) => $this->write($row, ['quantity' => max(1, round($row->quantity * $ratio))]));
        }
    }

    /** The unconfirmed simulated request follows the new verified area. Confirmed periods never change. */
    private function reprice(Association $group, Collection $farms): void
    {
        $verified = $farms->where('status.value', 'verified')->sum('area_ha');
        $group->subscriptions()->where('status', 'pending')->where('plan', 'Digital Farm Twin, dry season')->where('payment_reference', 'like', 'SIM-%')
            ->get()->each(fn ($period) => $this->write($period, ['price_centavos' => (int) round($verified * 9900)]));
    }

    /** Not a farmer edit, so no review transition, event or new timestamp. */
    private function write($model, array $values): void
    {
        $model->timestamps = false;
        $model->forceFill($values)->saveQuietly();
    }
}
