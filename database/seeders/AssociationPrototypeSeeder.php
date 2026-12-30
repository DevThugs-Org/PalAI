<?php

namespace Database\Seeders;

use App\Domain\Billing\Enums\SubscriptionStatus;
use App\Domain\Farming\Enums\FarmStatus;
use App\Domain\Farming\Enums\SeasonStatus;
use App\Domain\Membership\Enums\MembershipStatus;
use App\Models\AssistanceProgram;
use App\Models\Association;
use App\Models\Farm;
use App\Models\FarmPlot;
use App\Models\Role;
use App\Models\User;
use App\Notifications\AssociationAnnouncement;
use App\Services\AssociationPortalService;
use App\Services\AuditLogService;
use App\Services\GeoService;
use App\Services\SubscriptionBillingService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Local-only prototype workspace: one fictional rice association in Caraga.
 *
 * Every person, membership, consent decision, field boundary, measurement, price and
 * program below is invented. Field outlines come from an open, machine-made dataset of
 * visible fields (see data/bukid-likha-fields.json). They are not cadastral parcels and
 * do not say who owns or farms that land.
 *
 * It creates its own association and accounts, never edits existing rows, runs once, and
 * leaves the current subscription request pending for an administrator to confirm.
 */
class AssociationPrototypeSeeder extends Seeder
{
    public const ASSOCIATION = 'Bukid Likha Rice Farmers Association';

    /** 0-23 active (0-15 share records), 24-27 pending, 28 suspended, 29 rejected */
    private const MEMBERS = [
        'Rosalinda Magbanlag', 'Teodoro Lumacad', 'Marivic Salubong', 'Crisanto Baguhin', 'Nenita Dalogdog', 'Wilfredo Panaguiton',
        'Leonora Tagupa', 'Eduardo Malinaw', 'Josefina Catubay', 'Renato Sumilhig', 'Imelda Bantugan', 'Arnulfo Lagrada',
        'Corazon Makiling', 'Dionisio Yamomo', 'Perlita Anghag', 'Rogelio Tumulak', 'Analyn Hinayon', 'Florencio Dagatan',
        'Melinda Quibod', 'Santiago Olandag', 'Gemma Pagaran', 'Alfredo Bulawit', 'Lourdes Sabandal', 'Nestor Kalinisan',
        'Rowena Paglinawan', 'Domingo Hilawan', 'Jocelyn Matinong', 'Virgilio Salingay', 'Bernardo Lubguban', 'Estrella Pandacan',
    ];

    public const FARMS = [
        'Upper Canal Field', 'Bamboo Row Field', 'Mango Corner Field', 'Long Dike Field', 'Coconut Line Field', 'Footbridge Field',
        'Lower Canal Field', 'Acacia Field', 'Twin Paddies', 'Roadside Field', 'Sunrise Field', 'Old Granary Field',
        'Narra Field', 'Water Gate Field', 'Carabao Path Field', 'East Terrace Field', 'Stone Marker Field', 'Middle Paddy',
        'Heron Field', 'Windbreak Field', 'Nipa Hut Field', 'Clearwater Field', 'Bend Field', 'New Paddy',
        'Second Canal Field', 'Drying Floor Field', 'Banana Row Field', 'North Dike Field', 'Guava Corner Field', 'Threshing Field',
        'Deep Well Field', 'Seedbed Field', 'Moonrise Field', 'Last Paddy',
    ];

    private const SUBMITTED = [2, 9, 14, 17, 20, 26, 31];

    private const RETURNED = [11 => 'The western edge crosses the canal. Please retrace that side.', 22 => 'Declared area is larger than the drawn field. Please check both.', 29 => 'Please redraw the north corner and submit again.'];

    /** 18, 21 and 23 belong to members who keep records private, so their locations stay hidden. */
    private const DRAFT = [5, 18, 21, 23, 27, 33];

    private const VARIETIES = ['NSIC Rc 222', 'NSIC Rc 216', 'NSIC Rc 160', 'NSIC Rc 480', 'NSIC Rc 402'];

    /** category, pesos per hectare, days after planting, description */
    private const COSTS = [
        ['seed', 3200, 0, 'Certified seed'], ['labor', 13500, 2, 'Land preparation and transplanting'], ['fertilizer', 8600, 14, 'Complete fertilizer, basal'],
        ['fertilizer', 5200, 35, 'Urea topdressing'], ['pesticide', 2400, 48, 'Pest control'], ['equipment', 8500, 111, 'Combine harvester rental'], ['transport', 2100, 113, 'Hauling to buying station'],
    ];

    /** type, growth stage, days after planting, notes, [input, category, kg per hectare] */
    private const ACTIVITIES = [
        ['planting', 'Seedling', 0, 'Transplanted 18-day seedlings', null], ['irrigation', 'Seedling', 8, 'Kept shallow water after transplanting', null],
        ['fertilizing', 'Tillering', 14, 'Basal application', ['Complete 14-14-14', 'fertilizer', 200]], ['weeding', 'Tillering', 24, 'Hand weeding along the dikes', null],
        ['fertilizing', 'Panicle initiation', 35, 'Topdressing', ['Urea 46-0-0', 'fertilizer', 100]], ['observation', 'Flowering', 68, 'Even flowering, no lodging seen', null],
        ['irrigation', 'Maturity', 98, 'Drained field before harvest', null],
    ];

    private const ANNOUNCEMENTS = [
        190 => 'Wet season planting meeting this Saturday, 8:00 AM, at the association hall. Please bring your seed list.',
        142 => 'Irrigation canal clearing is on Thursday morning. Each block should send at least two members.',
        96 => 'Please update your farm records before harvest: plots, planting dates and expenses. Officers can help on weekdays.',
        52 => 'Dry season water rotation starts next week. The upper blocks receive water first, then the lower blocks.',
    ];

    /** @var list<array{Carbon, int, callable}> */
    private array $timeline = [];

    public function run(): void
    {
        $connection = DB::connection();
        $local = $connection->getDriverName() === 'sqlite' || in_array($connection->getConfig('host'), ['127.0.0.1', 'localhost', '::1'], true);
        if (! app()->environment(['local', 'testing']) || ! $local) {
            throw new \LogicException('Simulated records belong in a local development database only.');
        }
        if (Association::where('name', self::ASSOCIATION)->exists()) {
            $this->command?->info('Prototype workspace already exists. Nothing changed.');

            return;
        }
        if (User::where('email', 'like', '%@bukidlikha.example.test')->exists()) {
            throw new \LogicException('Prototype email already in use. No records changed.');
        }

        $password = Str::password(16, symbols: false);
        try {
            DB::transaction(fn () => $this->build(Hash::make($password)));
        } finally {
            Carbon::setTestNow();
        }

        $this->command?->warn('SIMULATED RECORDS ONLY. The current subscription request is still pending.');
        $this->command?->line('Officer: officer@bukidlikha.example.test');
        $this->command?->line('Administrator: admin@bukidlikha.example.test');
        $this->command?->line('A farmer who shares records: '.$this->email(self::MEMBERS[0]));
        $this->command?->line('One-time password for all new accounts: '.$password);
    }

    private function build(string $password): void
    {
        $now = Carbon::now()->startOfMinute();
        Carbon::setTestNow($now->copy()->subDays(520));
        $group = Association::create(['name' => self::ASSOCIATION, 'municipality' => 'Butuan City', 'province' => 'Agusan del Norte', 'contact' => AssociationPortalService::PROTOTYPE_MARK.'. Simulated records only.']);
        $admin = $this->user('Prototype Administrator', 'admin@bukidlikha.example.test', 'admin', $password);
        $officer = $this->user('Amparo Villareyna', 'officer@bukidlikha.example.test', 'association', $password);
        $group->members()->create(['user_id' => $officer->id, 'position' => 'officer'])->transition(MembershipStatus::Active, $admin->id);

        $users = [];
        foreach (self::MEMBERS as $index => $name) {
            $users[$index] = $this->user($name, $this->email($name), 'farmer', $password, sprintf('0900 000 %04d', 101 + $index));
            $this->membership($group, $users[$index], $officer, $index);
        }
        $farms = [];
        foreach (self::FARMS as $index => $name) {
            $this->farm($farms, $users[$index % 24], $officer, $index, $name);
        }
        $this->services($group, $officer, $admin);

        // Officers see activity in the order it was recorded, so replay everything by date.
        usort($this->timeline, fn ($a, $b) => [$a[0]->timestamp, $a[1]] <=> [$b[0]->timestamp, $b[1]]);
        foreach ($this->timeline as [$at, , $action]) {
            Carbon::setTestNow($at);
            $action();
        }
        Carbon::setTestNow($now);
        foreach ($farms as $index => $farm) {
            foreach ($farm->plots()->orderBy('id')->get() as $slot => $plot) {
                $this->seasons($plot, $index * 2 + $slot);
            }
        }
        $verified = Farm::visibleTo($officer)->where('status', 'verified')->sum('area_ha');
        app(SubscriptionBillingService::class)->request($group, ['plan' => 'Digital Farm Twin, dry season', 'starts_on' => today()->toDateString(), 'ends_on' => today()->addMonths(6)->toDateString(), 'payment_reference' => 'SIM-'.Str::upper(Str::random(8)), 'price_centavos' => (int) round($verified * 9900)], $officer->id);

        foreach ([
            ['Certified Palay Seed Support (simulated)', 'Example of a seed support listing. This program is fictional and no agency offers it.', 'Fictional rice farmers with a verified farm record', -12, 24],
            ['Farm Input Recovery Support (simulated)', 'Example of a recovery listing after a damaged crop. This program is fictional and no agency offers it.', 'Fictional farmers with a recorded crop loss', -5, 40],
            ['Rice Mechanization Training (simulated)', 'Example of an upcoming training listing. This program is fictional and no agency offers it.', 'Fictional association members aged 18 and above', 18, 50],
        ] as [$name, $description, $eligibility, $opens, $closes]) {
            AssistanceProgram::firstOrCreate(['name' => $name], compact('description', 'eligibility') + ['opens_on' => today()->addDays($opens), 'closes_on' => today()->addDays($closes)]);
        }
    }

    /** Hour and minute vary so the activity log does not look batch-made. */
    private function on(float $daysAgo, callable $action): void
    {
        $order = count($this->timeline);
        $at = Carbon::now()->addDays(520)->subDays((int) $daysAgo)->setTime(8 + $order % 8, $order * 17 % 60);
        $this->timeline[] = [$at->isAfter(Carbon::now()->addDays(520)) ? Carbon::now()->addDays(520) : $at, $order, $action];
    }

    private function user(string $name, string $email, string $role, string $password, ?string $phone = null): User
    {
        $user = new User(['name' => $name, 'email' => $email, 'password' => $password, 'locale' => 'en', 'phone' => $phone]);
        $user->role()->associate(Role::whereName($role)->firstOrFail());
        $user->save();

        return $user;
    }

    private function email(string $name): string
    {
        return Str::slug($name, '.').'@bukidlikha.example.test';
    }

    private function membership(Association $group, User $user, User $officer, int $index): void
    {
        $requested = match (true) {
            $index < 22 => 500 - $index * 9,
            $index < 24 => [22 => 26, 23 => 5][$index],
            $index < 28 => 9 - ($index - 24) * 2,
            default => 60 - $index,
        };
        $this->on($requested, fn () => $group->members()->create(['user_id' => $user->id, 'position' => 'member']));
        $decide = fn (MembershipStatus $status) => fn () => $group->members()->where('user_id', $user->id)->sole()->transition($status, $officer->id);
        if ($index >= 24 && $index < 28) {
            return; // These requests wait for the officer.
        }
        $this->on($requested - 2, $decide($index === 29 ? MembershipStatus::Rejected : MembershipStatus::Active));
        if ($index === 28) {
            $this->on(12, $decide(MembershipStatus::Suspended));
        }
        if ($index < 16) {
            $this->on($index === 15 ? 2 : $requested - 6, function () use ($group, $user) {
                $member = $group->members()->where('user_id', $user->id)->sole();
                $member->forceFill(['records_shared_at' => now()])->save();
                app(AuditLogService::class)->record('RecordSharingGranted', $member->id, $user->id, ['association_id' => $group->id, 'purpose' => 'association_records_v1', 'synthetic' => true]);
            });
        }
    }

    private function farm(array &$farms, User $farmer, User $officer, int $index, string $name): void
    {
        $status = match (true) {
            in_array($index, self::SUBMITTED, true) => 'submitted', isset(self::RETURNED[$index]) => 'returned', in_array($index, self::DRAFT, true) => 'draft', default => 'verified',
        };
        $reviewed = match (true) {
            $index === 22 => 4, $status === 'returned' => 6 + $index % 5, $index % 11 === 1 => 1 + $index % 3, default => 40 + $index * 7
        };
        $submitted = $status === 'submitted' ? 1 + $index % 8 : $reviewed + 3;
        $field = self::field($index);
        $this->on($status === 'draft' ? 10 + $index : $submitted + 4, function () use (&$farms, $farmer, $index, $name, $field) {
            $farm = new Farm(['user_id' => $farmer->id]);
            $farm->revise(['name' => $name] + $field['farm']);
            foreach ($field['plots'] as $plot) {
                $farm->addPlot($plot);
            }
            $farms[$index] = $farm;
        });
        if ($status !== 'draft') {
            $this->on($submitted, function () use (&$farms, $index) {
                $farms[$index]->submit();
            });
        }
        if ($status === 'verified' || $status === 'returned') {
            $this->on($reviewed, function () use (&$farms, $index, $status, $officer) {
                $farms[$index]->review(FarmStatus::from($status), $officer, self::RETURNED[$index] ?? null);
            });
        }
    }

    /** Past periods go through the normal request, confirmation and expiry steps. */
    private function services(Association $group, User $officer, User $admin): void
    {
        foreach ([[402, 182, 24, 'Digital Farm Twin, trial period'], [215, 180, 31, 'Digital Farm Twin, wet season']] as [$starts, $length, $hectares, $plan]) {
            $period = fn () => $group->subscriptions()->where('plan', $plan)->sole();
            $this->on($starts + 4, fn () => app(SubscriptionBillingService::class)->request($group, ['plan' => $plan, 'starts_on' => today()->addDays(4)->toDateString(), 'ends_on' => today()->addDays(4 + $length)->toDateString(), 'payment_reference' => 'SIM-'.Str::upper(Str::random(8)), 'price_centavos' => $hectares * 9900], $officer->id));
            $this->on($starts + 2, fn () => $period()->transition(SubscriptionStatus::Active, $admin->id));
            $this->on($starts - $length - 1, fn () => $period()->transition(SubscriptionStatus::Expired, null));
        }
        foreach (self::ANNOUNCEMENTS as $daysAgo => $message) {
            $this->on($daysAgo, function () use ($group, $officer, $message) {
                $id = (string) Str::uuid();
                $group->members()->where('status', 'active')->where('position', 'member')->with('user')->get()->each(fn ($member) => $member->user->notify(new AssociationAnnouncement($message, $id)));
                app(AuditLogService::class)->record('AnnouncementSent', $group->id, $officer->id, ['announcement_id' => $id]);
            });
        }
    }

    private function seasons(FarmPlot $plot, int $seed): void
    {
        foreach ([[555, 18], [360, 20], [190, 18], [38, 27]] as $cycle => [$daysAgo, $spread]) {
            if ($cycle === 0 && $seed % 3 === 0) {
                continue; // Some farmers started recording later.
            }
            if ($cycle === 3 && $seed % 9 === 4) {
                $plot->seasons()->create(['variety' => self::VARIETIES[$seed % 5], 'planted_on' => today()->addDays(9 + $seed % 12), 'status' => 'planned']);

                continue;
            }
            $this->season($plot, $daysAgo + (int) round(self::noise("plant{$seed}-{$cycle}") * $spread), $seed, $cycle);
        }
    }

    /** Uses the domain methods, so dates, transitions and totals obey the same rules as real entries. */
    private function season(FarmPlot $plot, int $daysAgo, int $seed, int $cycle): void
    {
        $planted = today()->subDays($daysAgo);
        $season = $plot->seasons()->create(['variety' => self::VARIETIES[($seed + intdiv($cycle, 2)) % 5], 'planted_on' => $planted, 'status' => 'planned']);
        $plot->startSeason($season);
        $abandoned = $cycle === 2 && $seed === 14;
        $until = $abandoned ? 60 : $daysAgo;
        foreach (self::COSTS as $row => [$category, $perHectare, $after, $description]) {
            if ($after <= $until) {
                $pesos = round($perHectare * $plot->area_ha * (1 + self::noise("cost{$seed}-{$cycle}-{$row}") * 0.14) / 10) * 10;
                $season->expenses()->create(['category' => $category, 'amount_centavos' => (int) $pesos * 100, 'spent_on' => $planted->copy()->addDays($after), 'description' => $description]);
            }
        }
        foreach (self::ACTIVITIES as [$type, $stage, $after, $notes, $input]) {
            if ($after <= $until) {
                $season->logActivity(['type' => $type, 'growth_stage' => $stage, 'performed_at' => $planted->copy()->addDays($after)->setTime(6 + $seed % 4, 30), 'notes' => $notes]
                    + ($input ? ['input' => ['name' => $input[0], 'category' => $input[1], 'quantity' => round($input[2] * $plot->area_ha), 'unit' => 'kg']] : []));
            }
        }
        if ($abandoned) {
            $season->finish(SeasonStatus::Abandoned, $planted->copy()->addDays(62)->toDateString());
        } elseif ($daysAgo >= 125) {
            $dry = $cycle === 1;
            $date = $planted->copy()->addDays(112)->toDateString();
            $perHectare = ($dry ? 4050 : 3350) + self::noise("farm{$seed}") * 420 + self::noise("yield{$seed}-{$cycle}") * 330;
            $season->recordHarvest(['harvested_on' => $date, 'quantity_kg' => round($plot->area_ha * $perHectare / 5) * 5, 'price_per_kg_centavos' => ($dry ? 1950 : 1800) + (int) round(self::noise("price{$seed}-{$cycle}") * 13) * 10]);
            $season->finish(SeasonStatus::Harvested, $date);
        }
    }

    /**
     * Outline, centre and areas of one illustrative farm, with its plots.
     *
     * @return array{farm: array<string, mixed>, plots: list<array<string, mixed>>}
     */
    public static function field(int $index): array
    {
        static $fields;
        $fields ??= json_decode(file_get_contents(__DIR__.'/data/bukid-likha-fields.json'), true, flags: JSON_THROW_ON_ERROR)['fields'];
        $geo = app(GeoService::class);
        $polygon = fn (array $ring) => ['type' => 'Polygon', 'coordinates' => [$ring]];
        $corners = array_slice($fields[$index]['boundary'], 0, -1);
        $computed = $geo->area($polygon($fields[$index]['boundary']));
        // Farmers rarely declare exactly what a boundary measures.
        $declared = round($computed * (0.985 + self::noise('declared'.$index) * 0.045), 2);
        $centre = array_map(fn ($axis) => round((min(array_column($corners, $axis)) + max(array_column($corners, $axis))) / 2, 7), [0, 1]);
        $plots = array_map(fn ($ring) => [$polygon($ring), $geo->area($polygon($ring))], $fields[$index]['plots']);
        $scale = min(1, $declared * 0.99 / array_sum(array_column($plots, 1)));

        return [
            'farm' => ['area_ha' => number_format($declared, 4, '.', ''), 'latitude' => $centre[1], 'longitude' => $centre[0], 'boundary' => $polygon($fields[$index]['boundary'])],
            'plots' => array_map(fn ($plot, $slot) => ['name' => 'Plot '.'AB'[$slot], 'area_ha' => number_format($plot[1] * $scale, 4, '.', ''), 'boundary' => $plot[0]], $plots, array_keys($plots)),
        ];
    }

    /** Repeatable value from -1 to 1, so every run draws the same workspace. */
    private static function noise(string $key): float
    {
        return crc32('bukid-likha:'.$key) / 4294967295 * 2 - 1;
    }
}
