<?php

namespace Database\Seeders;

use App\Domain\Farming\Enums\FarmStatus;
use App\Domain\Farming\Enums\SeasonStatus;
use App\Domain\Membership\Enums\MembershipStatus;
use App\Models\AssistanceProgram;
use App\Models\Association;
use App\Models\Farm;
use App\Models\FarmPlot;
use App\Models\Role;
use App\Models\Subscription;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Optional, local-only synthetic data for demonstrating the Association Portal.
 * Adds to the [DEMO] association; never edits existing rows or activates a subscription.
 * Set PALAI_DEMO_SIMULATE_CONSENT=1 to let the new fictional farmers start with sharing on.
 */
class AssociationPortalShowcaseSeeder extends Seeder
{
    private const FARMERS = ['Ana Reyes', 'Benito Cruz', 'Carla Dizon', 'Danilo Ramos', 'Elena Torres', 'Felix Navarro', 'Gloria Santos', 'Hector Lim', 'Irene Flores', 'Jose Mercado', 'Karen Villa'];

    /** farmer, name, hectares, metres east, metres north, status, days since each planting (last may still be growing) */
    private const FARMS = [
        [0, 'Riverside Field', 1.8, -430, 330, 'verified', [445, 300, 60]],
        [1, 'Bamboo Field', 1.2, -190, 360, 'verified', [415, 265, 45]],
        [2, 'Upper Terrace', 0.9, 60, 390, 'verified', [385, 235, 30]],
        [3, 'Crossroads Field', 2.1, -470, 60, 'verified', [350, 205, 75]],
        [4, 'Mango Tree Field', 1.4, -230, 90, 'submitted', [330, 175]],
        [5, 'Canal Side Field', 1.6, 420, 330, 'submitted', [285, 150, 20]],
        [6, 'Lower Paddy', 1.1, -420, -210, 'returned', [255, 135]],
        [7, 'East Field', 1.3, 440, 60, 'draft', [220]],
        [0, 'Schoolyard Field', 0.8, -170, -190, 'verified', [310, 140]],
        [3, 'New Clearing', 0.6, 300, -190, 'draft', []],
    ];

    private const VARIETIES = ['[DEMO] NSIC Rc 222', '[DEMO] NSIC Rc 216', '[DEMO] NSIC Rc 160'];

    /** category => [pesos per hectare, days after planting] */
    private const COSTS = ['seed' => [3500, 0], 'labor' => [14000, 12], 'fertilizer' => [9500, 24], 'pesticide' => [2800, 45], 'equipment' => [6500, 108], 'transport' => [1800, 112]];

    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new \LogicException('Synthetic development data only.');
        }
        $this->call(AssociationPortalDemoSeeder::class);
        $group = Association::where('name', '[DEMO] PalAI Rice Growers')->sole();
        if (User::where('email', 'like', 'showcase.farmer%@example.test')->exists()) {
            $this->command?->info('Showcase data already exists. Nothing changed.');

            return;
        }
        $officer = $group->members()->where('position', 'officer')->where('status', 'active')->firstOrFail()->user;
        $consent = getenv('PALAI_DEMO_SIMULATE_CONSENT') === '1';
        $password = Str::password(20);

        DB::transaction(function () use ($group, $officer, $consent, $password) {
            $farmers = $this->farmers($group, $officer, $consent, $password);
            foreach (self::FARMS as $index => $farm) {
                $this->farm($farmers[$farm[0]], $officer, $index, $farm);
            }
            $past = new Subscription(['association_id' => $group->id, 'plan' => '[DEMO] Past manual period', 'starts_on' => today()->subMonths(3), 'ends_on' => today()->subMonths(2), 'payment_reference' => 'DEMO-PAST-'.Str::uuid(), 'price_centavos' => 100]);
            $past->forceFill(['status' => 'expired'])->save();
            foreach ([['[DEMO] Certified seed support', -10, 20], ['[DEMO] Farm input recovery support', 14, 45]] as [$name, $opens, $closes]) {
                AssistanceProgram::firstOrCreate(['name' => $name], ['description' => 'Synthetic program for demonstration only. Not an offer from any agency.', 'eligibility' => 'Fictional rice farmers in this demo', 'opens_on' => today()->addDays($opens), 'closes_on' => today()->addDays($closes)]);
            }
        });

        $this->command?->warn('SYNTHETIC DATA ONLY. Subscription not activated.');
        $this->command?->line('New farmer accounts: showcase.farmer01@example.test to showcase.farmer11@example.test');
        $this->command?->line('One-time password for these new accounts: '.$password);
        $this->command?->info($consent ? 'Simulated sharing consent recorded for 6 fictional farmers.' : 'No sharing consent was simulated. Each farmer can grant it in Profile.');
    }

    private function farmers(Association $group, User $officer, bool $consent, string $password): array
    {
        $role = Role::whereName('farmer')->firstOrFail();
        $farmers = [];
        foreach (self::FARMERS as $index => $name) {
            $user = new User(['name' => '[DEMO] '.$name, 'email' => sprintf('showcase.farmer%02d@example.test', $index + 1), 'password' => $password, 'locale' => 'en']);
            $user->role()->associate($role);
            $user->save();
            $farmers[] = $user;
            $member = $group->members()->create(['user_id' => $user->id, 'position' => 'member']);
            if ($index === 8 || $index === 9) {
                continue; // Two requests stay pending.
            }
            $member->transition(MembershipStatus::Active, $officer->id);
            if ($index === 10) {
                $member->transition(MembershipStatus::Suspended, $officer->id);
            } elseif ($consent && $index < 6) {
                $member->forceFill(['records_shared_at' => now()])->save();
                app(AuditLogService::class)->record('RecordSharingGranted', $member->id, $user->id, ['association_id' => $group->id, 'purpose' => 'association_records_v1', 'synthetic' => true]);
            }
        }

        return $farmers;
    }

    private function farm(User $farmer, User $officer, int $index, array $definition): void
    {
        [, $name, $area, $east, $north, $status, $plantings] = $definition;
        $boundary = $this->polygon($east, $north, $area * (1 + (($index % 3) - 1) * 0.02), 0, 1);
        $farm = new Farm(['user_id' => $farmer->id]);
        $farm->revise(['name' => '[DEMO] '.$name, 'area_ha' => number_format($area, 4, '.', ''), 'latitude' => $boundary['coordinates'][0][0][1], 'longitude' => $boundary['coordinates'][0][0][0], 'boundary' => $boundary]);
        foreach ([['[DEMO] Plot A', 0.02, 0.58], ['[DEMO] Plot B', 0.62, 0.98]] as [$plot, $from, $to]) {
            $farm->addPlot(['name' => $plot, 'area_ha' => number_format($area * ($to - $from) * 0.94, 4, '.', ''), 'boundary' => $this->polygon($east, $north, $area * (1 + (($index % 3) - 1) * 0.02), $from, $to, 0.03)]);
        }
        foreach ($farm->plots()->orderBy('id')->get() as $slot => $plot) {
            foreach ($plantings as $cycle => $days) {
                $this->season($plot, $days - $slot * 9, $index + $cycle + $slot);
            }
        }
        if ($index === 7) {
            $farm->plots()->first()->seasons()->create(['variety' => self::VARIETIES[0], 'planted_on' => today()->addDays(18), 'status' => 'planned']);
        }
        if ($status !== 'draft') {
            $farm->submit();
        }
        if ($status === 'verified' || $status === 'returned') {
            $farm->review(FarmStatus::from($status), $officer, $status === 'returned' ? '[DEMO] Please retrace the western boundary.' : null);
        }
    }

    /** Records one season through the domain methods so dates, areas and totals stay consistent. */
    private function season(FarmPlot $plot, int $daysAgo, int $seed): void
    {
        $planted = today()->subDays($daysAgo);
        $season = $plot->seasons()->create(['variety' => self::VARIETIES[$seed % 3], 'planted_on' => $planted, 'status' => 'planned']);
        $plot->startSeason($season);
        foreach (self::COSTS as $category => [$perHectare, $after]) {
            if ($after <= $daysAgo) {
                $season->expenses()->create(['category' => $category, 'amount_centavos' => (int) round($perHectare * $plot->area_ha * (0.94 + $seed % 5 * 0.03)) * 100, 'spent_on' => $planted->copy()->addDays($after), 'description' => '[DEMO] Synthetic '.$category.' expense']);
            }
        }
        $season->logActivity(['type' => 'planting', 'growth_stage' => 'Seedling', 'performed_at' => $planted->copy()->setTime(7, 0), 'notes' => '[DEMO] Transplanted seedlings']);
        if ($daysAgo >= 24) {
            $season->logActivity(['type' => 'fertilizing', 'growth_stage' => 'Tillering', 'performed_at' => $planted->copy()->addDays(24)->setTime(8, 0), 'notes' => '[DEMO] First topdressing', 'input' => ['name' => 'Urea', 'category' => 'fertilizer', 'quantity' => round(100 * $plot->area_ha, 2), 'unit' => 'kg']]);
        }
        if ($daysAgo >= 120) {
            $harvested = $planted->copy()->addDays(112);
            $season->recordHarvest(['harvested_on' => $harvested->toDateString(), 'quantity_kg' => round($plot->area_ha * (3700 + $seed % 6 * 190), 1), 'price_per_kg_centavos' => 1750 + $seed % 5 * 90]);
            $season->finish(SeasonStatus::Harvested, $harvested->toDateString());
        }
    }

    /** A slightly skewed four-sided field of the given size; $from and $to cut a strip out of it. */
    private function polygon(float $east, float $north, float $hectares, float $from, float $to, float $inset = 0): array
    {
        $width = sqrt($hectares * 10000 * 1.25);
        $height = $hectares * 10000 / $width;
        $points = [];
        foreach ([[$from, $inset], [$to, $inset], [$to, 1 - $inset], [$from, 1 - $inset]] as [$u, $v]) {
            $x = $east + $u * $width + $v * $height * 0.18;
            $y = $north + $v * $height + $u * $width * 0.08;
            $points[] = [round(122.5 + $x / (111195 * cos(deg2rad(10.7))), 7), round(10.7 + $y / 111195, 7)];
        }

        return ['type' => 'Polygon', 'coordinates' => [[...$points, $points[0]]]];
    }
}
