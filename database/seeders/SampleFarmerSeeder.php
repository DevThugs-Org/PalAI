<?php

namespace Database\Seeders;

use App\Domain\Assistance\Enums\ApplicationStatus;
use App\Domain\Assistance\Enums\LossReportStatus;
use App\Domain\Farming\Enums\FarmStatus;
use App\Domain\Farming\Enums\SeasonStatus;
use App\Domain\Knowledge\Enums\MaterialStatus;
use App\Domain\Membership\Enums\MembershipStatus;
use App\Models\AssistanceApplication;
use App\Models\AssistanceProgram;
use App\Models\Association;
use App\Models\AssociationMember;
use App\Models\AuditLog;
use App\Models\CropSeason;
use App\Models\Expense;
use App\Models\Farm;
use App\Models\FarmPlot;
use App\Models\IncomeLossReport;
use App\Models\InfoMaterial;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\SampleData;
use App\Services\SamplePeople;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use LogicException;
use Random\Engine\Mt19937;
use Random\Randomizer;
use RuntimeException;
use stdClass;
use Throwable;

/**
 * Invented farmers and records for the Tandag City associations.
 * Each step is planned with a date, then replayed in date order through the app's own actions.
 */
class SampleFarmerSeeder extends Seeder
{
    private const EVIDENCE = 'samples/evidence.png';

    /** Farmers in one batch: the sum of SIZES. */
    private const BATCH = 250;

    private const SIZES = [12, 9, 15, 8, 20, 11, 14, 6, 17, 10, 13, 7, 16, 12, 18, 9, 11, 14, 8, 9, 11];

    /** Relative harvest volume by calendar month. */
    private const HARVEST = [1 => 3, 4, 9, 10, 5, 2, 2, 4, 9, 10, 5, 3];

    private const CAUSES = ['Storm' => [18, [1, 2, 7, 8, 9, 10, 11, 12]], 'Flood' => [15, [1, 2, 10, 11, 12]], 'Pests' => [9, []], 'Drought' => [7, [3, 4, 5, 6]], 'Disease' => [6, []], 'Other' => [5, []]];

    public int $batches = 3;

    private Randomizer $random;

    private CarbonImmutable $now;

    private CarbonImmutable $from;

    private User $reviewer;

    /** @var array<string, array<int, Closure>> Steps by day, each day in the order they must happen. */
    private array $steps = [];

    private array $farmers = [];

    private array $seasons = [];

    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new LogicException('Sample data is only for local or testing use.');
        }
        $groups = Association::where('municipality', 'Tandag City')->whereNotNull('latitude')->orderBy('id')->get();
        if ($groups->isEmpty()) {
            throw new LogicException('Run TandagAssociationSeeder first.');
        }
        $existing = SampleData::farmerIds()->count();
        $done = intdiv($existing, self::BATCH);
        if ($done >= $this->batches) {
            $this->command?->warn("$existing sample farmers already exist. No changes made.");

            return;
        }
        for ($batch = $done; $batch < $this->batches; $batch++) {
            $this->addBatch($groups, $batch);
        }
        $this->command?->info(($this->batches - $done) * self::BATCH.' sample farmers added.');
    }

    /** Adds one group of farmers with their records. Earlier groups are not changed. */
    private function addBatch($groups, int $batch): void
    {
        $this->random = new Randomizer(new Mt19937(2027 + $batch));
        $this->now = CarbonImmutable::now();
        $this->from = $this->now->startOfMonth()->subMonths(11);
        $this->steps = $this->farmers = $this->seasons = [];
        $clock = Carbon::getTestNow();
        $this->evidence();
        try {
            DB::transaction(function () use ($groups, $batch) {
                Carbon::setTestNow($this->from->subDays(300));
                $this->reviewer = User::whereEmail(SampleData::REVIEWER)->first()
                    ?? $this->account('Sample reviewer', SampleData::REVIEWER, 'admin', 'en');
                $this->planFarmers($groups, $batch * self::BATCH);
                $this->planLosses();
                $this->planAssistance();
                if ($batch === 0) {
                    $this->planMaterials();
                }
                $this->replay();
            });
        } catch (Throwable $error) {
            if ($batch === 0) {
                Storage::disk('local')->delete(self::EVIDENCE);
            }
            throw $error;
        } finally {
            Carbon::setTestNow($clock);
        }
    }

    /** Runs the steps in order, spread over each day's working hours. */
    private function replay(): void
    {
        ksort($this->steps);
        foreach ($this->steps as $day => $steps) {
            $times = array_map(fn () => $this->int(480, 1000), $steps);
            sort($times);
            foreach ($steps as $i => $step) {
                Carbon::setTestNow(CarbonImmutable::parse($day)->addMinutes($times[$i])->min($this->now));
                $step();
            }
        }
    }

    private function int(int $from, int $to): int
    {
        return $this->random->getInt($from, $to);
    }

    private function pick(array $items): mixed
    {
        return $items[$this->int(0, count($items) - 1)];
    }

    /** Plans a step on a day, never later than today. */
    private function on(CarbonImmutable $day, Closure $step): void
    {
        $this->steps[$day->min($this->now)->toDateString()][] = $step;
    }

    private function daysAgo(int $days): CarbonImmutable
    {
        return $this->now->startOfDay()->subDays($days);
    }

    /** @template T of Model @param class-string<T> $class @return T */
    private function make(string $class, array $values): Model
    {
        $record = (new $class)->forceFill($values);
        $record->save();

        return $record;
    }

    private function account(string $name, string $email, string $role, string $locale, ?string $phone = null): User
    {
        return $this->make(User::class, ['name' => $name, 'email' => $email, 'phone' => $phone, 'locale' => $locale, 'email_verified_at' => now(),
            // Nobody knows this password.
            'password' => Hash::make(bin2hex(random_bytes(16)), ['rounds' => 4]), 'role_id' => Role::whereName($role)->sole()->id]);
    }

    private function planFarmers($groups, int $offset): void
    {
        foreach ($groups->values() as $g => $group) {
            // Only an association's own officer may review its members' farms.
            $email = SamplePeople::officer($g + 1);
            $officer = User::whereEmail($email)->whereHas('memberships', fn ($q) => $q->where('association_id', $group->id))->first();
            if (! $officer) {
                $officer = $this->account('Sample officer', $email, 'association', 'en');
                $this->make(AssociationMember::class, ['user_id' => $officer->id, 'association_id' => $group->id, 'position' => 'officer', 'status' => MembershipStatus::Active, 'joined_at' => now()]);
            }
            for ($i = 0; $i < self::SIZES[$g % count(self::SIZES)]; $i++) {
                $number = $offset + count($this->farmers) + 1;
                $this->planFarmer($group, $officer, $number);
            }
        }
    }

    private function planFarmer(Association $group, User $officer, int $number): void
    {
        $farmer = new stdClass;
        $farmer->member = match (true) {
            $number % 17 === 0 => MembershipStatus::Pending,
            $number % 29 === 0 => MembershipStatus::Suspended,
            $number % 37 === 0 => MembershipStatus::Left,
            default => MembershipStatus::Active,
        };
        $new = $farmer->member === MembershipStatus::Pending;
        $joined = $new ? $this->daysAgo($this->int(2, 20)) : $this->from->subDays($this->int(150, 260));
        $area = $this->int(5, 40) / 10;
        $state = $new ? $this->pick([FarmStatus::Draft, FarmStatus::Submitted]) : match ($number % 12) {
            3 => FarmStatus::Submitted, 7 => FarmStatus::Returned, default => FarmStatus::Verified,
        };
        $this->farmers[] = $farmer;

        $this->on($joined, function () use ($farmer, $group, $number, $area) {
            $person = SamplePeople::farmer($number);
            $farmer->user = $this->account($person['name'], $person['email'], 'farmer', ['ceb', 'fil', 'en'][$number % 3], $person['phone']);
            $farmer->membership = $this->make(AssociationMember::class, ['user_id' => $farmer->user->id, 'association_id' => $group->id]);
            $farmer->farm = $this->make(Farm::class, ['user_id' => $farmer->user->id, 'name' => 'Palayan '.$number, 'area_ha' => $area,
                'latitude' => $group->latitude + $this->int(-60, 60) / 10000, 'longitude' => $group->longitude + $this->int(-60, 60) / 10000]);
        });
        if (! $new) {
            $this->on($joined->addDays(3), fn () => $farmer->membership->transition(MembershipStatus::Active, $officer->id));
        }
        if (in_array($farmer->member, [MembershipStatus::Suspended, MembershipStatus::Left], true)) {
            $this->on($this->daysAgo($this->int(5, 60)), fn () => $farmer->membership->transition($farmer->member, $officer->id));
        }
        if ($state !== FarmStatus::Draft) {
            $this->on($joined->addDay(), fn () => $farmer->farm->submit());
        }
        if (in_array($state, [FarmStatus::Verified, FarmStatus::Returned], true)) {
            $this->on($joined->addDays($this->int(4, 15)), fn () => $farmer->farm->review($state, $officer, $state === FarmStatus::Returned ? 'Please check the declared area.' : null));
        }
        // Larger farms are split into two plots.
        $areas = $area >= 1.5 ? [round($area * 0.6, 1), round($area * 0.3, 1)] : [$area];
        foreach ($areas as $p => $size) {
            $plot = new stdClass;
            $this->on($joined, fn () => $plot->model = $this->make(FarmPlot::class, ['farm_id' => $farmer->farm->id, 'name' => ['East plot', 'West plot'][$p], 'area_ha' => $size]));
            if (! $new) {
                $this->planSeasons($farmer, $plot, $size, $number + 7 * $p);
            }
        }
    }

    private function planSeasons(stdClass $farmer, stdClass $plot, float $area, int $turn): void
    {
        $first = $this->harvestDay($turn);
        $days = [$first];
        // A second crop about half a year later gives two harvest peaks.
        $second = $first->addDays($this->int(165, 200));
        $second = $second < $this->now->startOfDay() ? $second : $first->subDays($this->int(165, 200));
        if ($second >= $this->from && $this->int(1, 10) <= 7) {
            $days[] = $second;
        }
        sort($days);
        foreach ($days as $day) {
            $this->planSeason($farmer, $plot, $area, $day->subDays($this->int(105, 118)), $day);
        }
        $free = (int) end($days)->diffInDays($this->now->startOfDay());
        if ($free > 25) {
            $this->planSeason($farmer, $plot, $area, $this->daysAgo($this->int(5, min($free - 15, 95))), null);
        }
    }

    private function harvestDay(int $turn): CarbonImmutable
    {
        $length = fn (CarbonImmutable $month) => $month->isSameMonth($this->now) ? $this->now->day : $month->daysInMonth;
        // Every month gets some harvests; the rest follow the seasonal pattern.
        if ($turn <= 36) {
            $month = $this->from->addMonths($turn % 12);
        } else {
            $weights = [];
            for ($i = 0; $i < 12; $i++) {
                $month = $this->from->addMonths($i);
                $weights[$i] = (int) round(100 * self::HARVEST[$month->month] * $length($month) / $month->daysInMonth);
            }
            $roll = $this->int(1, array_sum($weights));
            foreach ($weights as $i => $weight) {
                if (($roll -= $weight) <= 0) {
                    break;
                }
            }
            $month = $this->from->addMonths($i);
        }

        return $month->addDays($this->int(0, $length($month) - 1));
    }

    private function planSeason(stdClass $farmer, stdClass $plot, float $area, CarbonImmutable $planted, ?CarbonImmutable $harvested): void
    {
        $season = new stdClass;
        $season->farmer = $farmer;
        $season->planted = $planted;
        $season->end = $harvested ?? $this->now->startOfDay();
        $season->active = $harvested === null;
        $this->seasons[] = $season;
        $variety = $this->pick(['NSIC Rc 222', 'NSIC Rc 222', 'NSIC Rc 160', 'NSIC Rc 216', 'PSB Rc 82', 'NSIC Rc 402']);
        $this->on($planted, fn () => $season->model = $this->make(CropSeason::class, ['farm_plot_id' => $plot->model->id, 'variety' => $variety, 'planted_on' => $planted, 'status' => SeasonStatus::Active]));
        foreach (['seed' => [2, 220000], 'fertilizer' => [28, 650000], 'labor' => [60, 900000]] as $category => [$after, $cost]) {
            $day = $planted->addDays($after);
            if ($day <= $season->end) {
                $amount = (int) round($area * $cost * $this->int(80, 120) / 10000) * 100;
                $this->on($day, fn () => $this->make(Expense::class, ['crop_season_id' => $season->model->id, 'category' => $category, 'spent_on' => $day, 'amount_centavos' => $amount]));
            }
        }
        if ($harvested) {
            $data = ['harvested_on' => $harvested->toDateString(), 'quantity_kg' => round($area * $this->int(3200, 5000)), 'price_per_kg_centavos' => $this->int(170, 225) * 10];
            $this->on($harvested, function () use ($season, $data) {
                $season->model->recordHarvest($data);
                $season->model->finish(SeasonStatus::Harvested, $data['harvested_on']);
            });
        }
    }

    private function planLosses(): void
    {
        $causes = [];
        foreach (self::CAUSES as $cause => [$count, $months]) {
            array_push($causes, ...array_fill(0, $count, [$cause, $months]));
        }
        $causes = $this->random->shuffleArray($causes);
        $seasons = $this->random->shuffleArray($this->seasons);
        foreach ($causes as $i => [$cause, $months]) {
            $waiting = $i < 6;
            [$from, $to] = $waiting ? [$this->daysAgo(20), $this->daysAgo(6)] : [$this->from, $this->daysAgo(20)];
            $day = null;
            // Prefer the cause's usual months; accept any month when none fits.
            foreach ([$months, []] as $allowed) {
                foreach ($seasons as $key => $season) {
                    $start = $season->planted->addDays(10)->max($from);
                    $end = $season->end->min($to);
                    if (($waiting && ! $season->active) || $start > $end) {
                        continue;
                    }
                    $day = $start->addDays($this->int(0, (int) $start->diffInDays($end)));
                    if (! $allowed || in_array($day->month, $allowed, true)) {
                        unset($seasons[$key]);
                        break 2;
                    }
                    $day = null;
                }
            }
            if ($day) {
                $this->planLoss($season, $cause, $day, $i);
            }
        }
    }

    private function planLoss(stdClass $season, string $cause, CarbonImmutable $day, int $i): void
    {
        $case = new stdClass;
        $claimed = $this->int(50, 450) * 10000;
        $sent = $day->addDays($this->int(1, 3));
        $this->on($sent, function () use ($case, $season, $cause, $day, $claimed) {
            $case->model = $this->make(IncomeLossReport::class, ['user_id' => $season->farmer->user->id, 'crop_season_id' => $season->model->id, 'cause' => $cause,
                'occurred_on' => $day, 'claimed_centavos' => $claimed, 'evidence_path' => self::EVIDENCE]);
            $case->model->submit();
        });
        if ($i < 3) {
            return;
        }
        $opened = $sent->addDays($this->int(1, 3));
        $this->on($opened, fn () => $case->model->startReview($this->reviewer));
        if ($i < 6) {
            return;
        }
        [$decision, $reason] = match ($i % 8) {
            1 => [LossReportStatus::Rejected, 'The evidence does not match this plot.'],
            4 => [LossReportStatus::Returned, 'Please attach a clearer image.'],
            default => [LossReportStatus::Verified, 'Damage documented.'],
        };
        $verified = $decision === LossReportStatus::Verified ? intdiv($claimed * $this->int(6, 10), 10) : null;
        $this->on($opened->addDays($this->int(1, 12)), fn () => $case->model->decide($this->reviewer, $decision, $reason, $verified));
    }

    private function planAssistance(): void
    {
        $people = array_values(array_filter($this->farmers, fn ($farmer) => $farmer->member === MembershipStatus::Active));
        $programs = [
            ['Rice seed assistance', 'Certified rice seed for the next planting.', 75, -45],
            ['Fertilizer support', 'Fertilizer for plots with a current rice crop.', 50, -50],
            ['Irrigation pump repair', 'Repair of shared irrigation pumps.', 260, 170],
            ['Typhoon recovery support', 'Support for plots damaged by a typhoon.', 160, 80],
        ];
        foreach ($programs as $p => [$name, $description, $opens, $closes]) {
            $program = new stdClass;
            $program->model = AssistanceProgram::whereName($name)
                ->whereIn('id', AuditLog::where('action', 'ProgramCreated')->where('actor_id', $this->reviewer->id)->select('subject_id'))->first();
            if ($program->model) {
                // Applications must fit the dates the program already has.
                $opens = (int) $program->model->opens_on->diffInDays($this->now->startOfDay());
                $closes = (int) $program->model->closes_on->diffInDays($this->now->startOfDay());
            } else {
                $this->on($this->daysAgo($opens + 1), function () use ($program, $name, $description, $opens, $closes) {
                    $program->model = $this->make(AssistanceProgram::class, ['name' => $name, 'description' => $description.' Sample program for demonstration only.',
                        'eligibility' => 'Active members of a Tandag City rice association.', 'opens_on' => $this->daysAgo($opens), 'closes_on' => $this->daysAgo($closes)]);
                    app(AuditLogService::class)->record('ProgramCreated', $program->model->id, $this->reviewer->id);
                });
            }
            $open = $closes < 0;
            foreach (array_slice($this->random->shuffleArray($people), 0, 20) as $i => $farmer) {
                $waiting = $open && $i < 3;
                $sent = $waiting ? $this->daysAgo($this->int(4, 12)) : $this->daysAgo($this->int(max($closes, 14), $opens - 1));
                $this->planApplication($program, $farmer, $sent, $waiting ? $i : 10 * $p + $i);
            }
        }
    }

    /** Turns 0 and 1 wait to be started and turn 2 is in review. Other cases are decided or withdrawn. */
    private function planApplication(stdClass $program, stdClass $farmer, CarbonImmutable $sent, int $turn): void
    {
        $case = new stdClass;
        $statement = $this->pick(['I need support for my rice plot this season.', 'Part of my crop was damaged and I need help to replant.', 'This will help me prepare for the next planting.']);
        $this->on($sent, function () use ($case, $program, $farmer, $statement) {
            $case->model = $this->make(AssistanceApplication::class, ['assistance_program_id' => $program->model->id, 'user_id' => $farmer->user->id, 'details' => ['statement' => $statement]]);
            $case->model->submit();
        });
        if ($turn < 2) {
            return;
        }
        if ($turn % 17 === 0) {
            $this->on($sent->addDay(), fn () => $case->model->withdraw());

            return;
        }
        $opened = $sent->addDays($this->int(1, 3));
        $this->on($opened, fn () => $case->model->startReview($this->reviewer));
        if ($turn === 2) {
            return;
        }
        [$decision, $reason] = $turn % 4 === 0
            ? [ApplicationStatus::Rejected, 'The plot is outside the covered area.']
            : [ApplicationStatus::Approved, 'Eligibility confirmed.'];
        $this->on($opened->addDays($this->int(1, 10)), fn () => $case->model->decide($this->reviewer, $decision, $reason));
    }

    private function planMaterials(): void
    {
        $items = [
            ['Keeping a rice field journal', 'Records', 'en', 'Write down each plot, variety and planting date. Sample material for demonstration only.'],
            ['Paghahanda ng binhi', 'Seeds', 'fil', 'Itala ang petsa at dami ng binhing inihanda. Halimbawang babasahin lamang.'],
            ['Talaan sa ani', 'Harvest', 'ceb', 'Isulat ang petsa ug gibug-aton sa ani. Sampol nga basahon lamang.'],
            ['Photographing crop damage', 'Records', 'en', 'Take clear photos of the damaged plot and note the date. Sample material for demonstration only.'],
        ];
        foreach ($items as $i => [$title, $category, $locale, $body]) {
            $this->on($this->daysAgo(30 * $i + 9), function () use ($title, $category, $locale, $body) {
                $item = $this->make(InfoMaterial::class, compact('title', 'category', 'locale', 'body') + ['author_id' => $this->reviewer->id]);
                $item->transition(MaterialStatus::Published);
                app(AuditLogService::class)->record('MaterialCreated', $item->id, $this->reviewer->id);
            });
        }
    }

    /** One placeholder image serves every sample loss report. */
    private function evidence(): void
    {
        $image = imagecreatetruecolor(480, 280);
        imagefill($image, 0, 0, 0xE4F0E3);
        imagestring($image, 5, 24, 120, 'PalAI sample evidence - not a real photo', 0x173D27);
        ob_start();
        imagepng($image);
        if (! Storage::disk('local')->put(self::EVIDENCE, ob_get_clean())) {
            throw new RuntimeException('Could not save the sample evidence image.');
        }
    }
}
