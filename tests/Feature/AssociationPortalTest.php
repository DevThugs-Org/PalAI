<?php

namespace Tests\Feature;

use App\Models\AssistanceProgram;
use App\Models\Association;
use App\Models\AssociationMember;
use App\Models\CropSeason;
use App\Models\Expense;
use App\Models\Farm;
use App\Models\Harvest;
use App\Models\Role;
use App\Models\Subscription;
use App\Models\User;
use App\Services\AssociationMapService;
use App\Services\AssociationPortalService;
use App\Services\AuditLogService;
use Database\Seeders\AssociationPortalDemoSeeder;
use Database\Seeders\AssociationPortalShowcaseSeeder;
use Database\Seeders\AssociationPrototypeGeometrySeeder;
use Database\Seeders\AssociationPrototypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssociationPortalTest extends TestCase
{
    use RefreshDatabase;

    public function createApplication()
    {
        // Runs before RefreshDatabase can recreate any tables.
        $app = parent::createApplication();
        $config = $app->make('config');
        $driver = $config->get('database.default');
        $safe = ($driver === 'sqlite' && $config->get('database.connections.sqlite.database') === ':memory:' && ! $config->get('database.connections.sqlite.url'))
            || ($driver === 'mysql' && $config->get('database.connections.mysql.database') === 'palai_testing' && ! $config->get('database.connections.mysql.url'));
        if (! $safe) {
            throw new \LogicException('Association tests require SQLite memory or disposable CI palai_testing before database refresh.');
        }

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function workspace(): array
    {
        $group = Association::factory()->create();
        $officer = User::factory()->create(['role_id' => Role::whereName('association')->sole()->id]);
        AssociationMember::factory()->create(['association_id' => $group->id, 'user_id' => $officer->id, 'position' => 'officer', 'status' => 'active']);
        $season = CropSeason::factory()->create();
        $farmer = $season->farmPlot->farm->user;
        $member = AssociationMember::factory()->create(['association_id' => $group->id, 'user_id' => $farmer->id, 'position' => 'member', 'status' => 'active']);
        Subscription::factory()->create(['association_id' => $group->id, 'status' => 'active', 'starts_on' => today()->subDay(), 'ends_on' => today()->addMonth()]);

        return [$group, $officer, $farmer, $member, $season];
    }

    public function test_member_directory_filters_details_and_cross_association_denial(): void
    {
        [$group, $officer, $farmer, $member] = $this->workspace();
        $farmer->update(['name' => 'Rice Member One', 'phone' => '09170001111']);
        $pending = AssociationMember::factory()->create(['association_id' => $group->id, 'status' => 'pending']);
        $foreign = AssociationMember::factory()->create();
        $this->actingAs($officer)->get('/association/members?q=09170001111')->assertOk()->assertSee('Rice Member One')->assertDontSee($pending->user->email);
        $this->get('/association/members?status=pending')->assertOk()->assertSee($pending->user->email)->assertDontSee($farmer->email);
        $this->get('/association/members?q='.$member->id)->assertOk()->assertSee('Rice Member One');
        $this->get('/association/members/'.$member->id)->assertOk()->assertSee('Rice Member One');
        $this->get('/association/members/'.$foreign->id)->assertForbidden();
        $this->post('/association/members/'.$foreign->id, ['status' => 'active'])->assertForbidden();
        $this->post('/association/members/'.$pending->id, ['status' => 'active'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('active', $pending->fresh()->status->value);
        $this->post('/association/members/'.$pending->id, ['status' => 'rejected'])->assertStatus(422);
        $this->post('/association/members/'.$pending->id, ['status' => 'suspended'])->assertRedirect();
        $this->assertSame('suspended', $pending->fresh()->status->value);
    }

    public function test_records_and_csv_fail_closed_then_grant_and_revoke(): void
    {
        [$group, $officer, $farmer, $member, $season] = $this->workspace();
        Expense::factory()->create(['crop_season_id' => $season->id, 'amount_centavos' => 73129, 'description' => 'Sensitive fertilizer receipt']);
        Harvest::factory()->create(['crop_season_id' => $season->id, 'quantity_kg' => 42, 'price_per_kg_centavos' => 2000]);
        $this->actingAs($officer)->get('/association/records')->assertOk()->assertDontSee('Sensitive fertilizer receipt');
        $this->get('/association/reports/export')->assertOk()->assertStreamedContent("municipality,farms,amount_centavos,quantity_kg\n");
        $expense = Expense::where('crop_season_id', $season->id)->sole();
        $this->assertFalse($officer->can('view', $expense));
        $this->actingAs($farmer)->post('/farmer/profile/sharing/'.$member->id, ['share' => 1])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertNotNull($member->fresh()->records_shared_at);
        $this->assertTrue($officer->can('view', $expense));
        $this->actingAs($officer)->get('/association/records')->assertSee('Sensitive fertilizer receipt');
        $this->get('/association/reports')->assertOk()->assertSee('73129')->assertSee('840.00')->assertSee('108.71');
        $response = $this->get('/association/reports/export')->assertDownload('palai.csv');
        $this->assertStringContainsString('73129', $response->streamedContent());
        $this->actingAs($farmer)->post('/farmer/profile/sharing/'.$member->id, ['share' => 0])->assertRedirect();
        $this->actingAs($officer)->get('/association/records?member='.$farmer->id)->assertDontSee('Sensitive fertilizer receipt');
        $response = $this->get('/association/reports/export')->assertOk();
        $this->assertStringNotContainsString('73129', $response->streamedContent());
        $this->assertDatabaseHas('audit_logs', ['action' => 'RecordSharingGranted', 'actor_id' => $farmer->id, 'subject_id' => $member->id, 'subject_type' => 'AssociationMember']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'RecordSharingWithdrawn', 'actor_id' => $farmer->id]);
    }

    public function test_only_owning_active_farmer_can_share_and_suspension_clears_permission(): void
    {
        [$group, $officer, $farmer, $member] = $this->workspace();
        $other = User::factory()->create();
        $this->actingAs($other)->post('/farmer/profile/sharing/'.$member->id, ['share' => 1])->assertForbidden();
        $this->actingAs($officer)->post('/farmer/profile/sharing/'.$member->id, ['share' => 1])->assertForbidden();
        $this->actingAs($farmer)->post('/farmer/profile/sharing/'.$member->id, ['share' => 1])->assertRedirect();
        $this->actingAs($officer)->post('/association/members/'.$member->id, ['status' => 'suspended'])->assertRedirect();
        $this->assertNull($member->fresh()->records_shared_at);
        $this->actingAs($farmer)->post('/farmer/profile/sharing/'.$member->id, ['share' => 1])->assertForbidden();
        $this->actingAs($officer)->post('/association/members/'.$member->id, ['status' => 'active'])->assertRedirect();
        $this->assertNull($member->fresh()->records_shared_at);
    }

    public function test_farm_filters_details_review_and_stale_data_protection(): void
    {
        [$group, $officer, $farmer, $member, $season] = $this->workspace();
        $farm = $season->farmPlot->farm;
        $farm->submit();
        $farm->update(['name' => 'Accessible test farm']);
        $foreign = Farm::factory()->create(['name' => 'Foreign test farm']);
        $portal = app(AssociationPortalService::class);
        $this->actingAs($officer)->get('/association/farms?q='.urlencode($farmer->name).'&status=submitted')->assertOk()->assertSee($farm->name)->assertDontSee($foreign->name);
        $this->get('/association/farms/'.$farm->id)->assertOk()->assertSee('snapshot');
        $this->get('/association/farms/'.$foreign->id)->assertForbidden();
        $this->post('/association/farms/'.$foreign->id.'/review', ['status' => 'verified', 'snapshot' => $portal->farmSnapshot($foreign)])->assertForbidden();
        $snapshot = $portal->farmSnapshot($farm);
        $season->farmPlot->update(['name' => 'Changed plot']);
        $this->post('/association/farms/'.$farm->id.'/review', ['status' => 'verified', 'snapshot' => $snapshot])->assertSessionHasErrors('snapshot');
        $this->assertSame('submitted', $farm->fresh()->status->value);
        $this->post('/association/farms/'.$farm->id.'/review', ['status' => 'returned', 'snapshot' => $portal->farmSnapshot($farm)])->assertSessionHasErrors('review_note');
        $this->post('/association/farms/'.$farm->id.'/review', ['status' => 'returned', 'snapshot' => $portal->farmSnapshot($farm), 'review_note' => 'Please check boundary'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('returned', $farm->fresh()->status->value);
        $farm->refresh()->submit();
        $this->post('/association/farms/'.$farm->id.'/review', ['status' => 'verified', 'snapshot' => $portal->farmSnapshot($farm)])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('verified', $farm->fresh()->status->value);
    }

    public function test_premium_and_date_filters_preserve_privacy(): void
    {
        [$group, $officer, $farmer, $member, $season] = $this->workspace();
        $this->actingAs($farmer)->post('/farmer/profile/sharing/'.$member->id, ['share' => 1])->assertRedirect();
        Expense::factory()->create(['crop_season_id' => $season->id, 'spent_on' => '2025-01-10', 'amount_centavos' => 12345]);
        Expense::factory()->create(['crop_season_id' => $season->id, 'spent_on' => '2025-02-10', 'amount_centavos' => 67890]);
        $this->actingAs($officer)->get('/association/reports?from=2025-01-01&to=2025-01-31')->assertOk()->assertSee('12345')->assertDontSee('67890');
        $csv = $this->get('/association/reports/export?from=2025-01-01&to=2025-01-31')->streamedContent();
        $this->assertStringContainsString('12345', $csv);
        $this->assertStringNotContainsString('67890', $csv);
        $this->get('/association/reports?to=2025-01-31')->assertOk();
        $this->get('/association/reports?from=2025-02-01&to=2025-01-01')->assertSessionHasErrors('to');
        Subscription::where('association_id', $group->id)->update(['status' => 'cancelled']);
        $this->get('/association/reports')->assertForbidden()->assertSee(__('portal.locked_title'))->assertSee(route('association.subscription.index'))->assertDontSee('12345')->assertDontSee('123.45');
        $this->get('/association/reports/export')->assertForbidden();
        $this->post('/association/announcements', ['message' => 'Test'])->assertForbidden();
        $this->get('/association')->assertOk()->assertDontSee('12345');
    }

    public function test_empty_pages_localization_and_inactive_officer(): void
    {
        [$group, $officer, $farmer, $member] = $this->workspace();
        foreach (['en', 'fil', 'ceb'] as $locale) {
            $officer->update(['locale' => $locale]);
            foreach (['', '/members?q=doesnotexist', '/farms?q=doesnotexist', '/records', '/reports', '/assistance', '/subscription', '/announcements'] as $path) {
                $response = $this->actingAs($officer)->get('/association'.$path)->assertOk();
                $this->assertDoesNotMatchRegularExpression('/portal\.[a-z_]+/', $response->getContent());
            }
        }
        $officer->memberships()->update(['status' => 'suspended']);
        $this->get('/association')->assertForbidden();
        $this->get('/association/records')->assertForbidden();
    }

    public function test_other_association_data_cannot_leak_into_records_analytics_or_activity(): void
    {
        [$group, $officer, $farmer, $member, $season] = $this->workspace();
        [$otherGroup, $otherOfficer, $otherFarmer, $otherMember, $otherSeason] = $this->workspace();
        $this->actingAs($otherFarmer)->post('/farmer/profile/sharing/'.$otherMember->id, ['share' => 1])->assertRedirect();
        Expense::factory()->create(['crop_season_id' => $otherSeason->id, 'amount_centavos' => 9876543, 'description' => 'Foreign private receipt']);
        Harvest::factory()->create(['crop_season_id' => $otherSeason->id, 'quantity_kg' => 9876]);
        app(AuditLogService::class)->record('AnnouncementSent', $otherGroup->id, $otherOfficer->id, ['announcement_id' => 'foreign-announcement']);
        $this->actingAs($officer)->get('/association/records?member='.$otherFarmer->id)->assertOk()->assertDontSee('Foreign private receipt');
        $this->get('/association/reports')->assertOk()->assertDontSee('9876543')->assertDontSee('9,876');
        $this->assertStringNotContainsString('9876543', $this->get('/association/reports/export')->streamedContent());
        $this->get('/association/announcements')->assertOk()->assertDontSee('foreign-announcement');
        $data = app(AssociationPortalService::class)->dashboard($officer);
        $this->assertSame(1, $data['counts']['registered_farms']);
        $this->assertEquals(0, $data['harvestKg']);
        $this->assertFalse($data['activity']->contains(fn ($entry) => $entry->subject_type === 'Association' && $entry->subject_id === $otherGroup->id));
    }

    public function test_demo_seeder_is_explicit_synthetic_idempotent_and_never_grants_consent(): void
    {
        $this->seed(AssociationPortalDemoSeeder::class);
        $group = Association::where('name', '[DEMO] PalAI Rice Growers')->sole();
        $this->assertSame(3, $group->members()->count());
        $this->assertSame(0, $group->members()->whereNotNull('records_shared_at')->count());
        $this->assertSame('pending', $group->subscriptions()->sole()->status->value);
        $password = User::whereEmail('portal.farmer@example.test')->sole()->password;
        $this->seed(AssociationPortalDemoSeeder::class);
        $this->assertSame(1, Association::count());
        $this->assertSame($password, User::whereEmail('portal.farmer@example.test')->sole()->password);
    }

    public function test_summary_csv_requires_premium_and_filters_consented_financial_data(): void
    {
        [$group, $officer, $farmer, $member, $season] = $this->workspace();
        Expense::factory()->create(['crop_season_id' => $season->id, 'amount_centavos' => 12345, 'spent_on' => '2025-01-10']);
        $response = $this->actingAs($officer)->get('/association/reports/summary-export')->assertDownload('palai-association-summary.csv');
        $this->assertStringContainsString('declared_area', $response->streamedContent());
        $this->assertStringNotContainsString('123.45', $response->streamedContent());
        $this->actingAs($farmer)->post('/farmer/profile/sharing/'.$member->id, ['share' => 1])->assertRedirect();
        $response = $this->actingAs($officer)->get('/association/reports/summary-export?from=2025-01-01&to=2025-01-31')->assertOk();
        $this->assertStringContainsString('cost,123.45,PHP', $response->streamedContent());
        $response = $this->get('/association/reports/summary-export?from=2025-02-01')->assertOk();
        $this->assertStringNotContainsString('123.45', $response->streamedContent());
        Subscription::where('association_id', $group->id)->update(['status' => 'cancelled']);
        $this->get('/association/reports/summary-export')->assertForbidden();
    }

    public function test_locked_reports_are_only_explained_to_officers_of_that_association(): void
    {
        [$group, $officer, $farmer] = $this->workspace();
        Subscription::where('association_id', $group->id)->update(['status' => 'pending']);
        $this->actingAs($officer)->get('/association/reports')->assertForbidden()->assertSee(__('portal.sub_pending'));
        $this->actingAs($farmer)->get('/association/reports')->assertForbidden()->assertDontSee(__('portal.locked_title'));
        Subscription::where('association_id', $group->id)->update(['status' => 'active', 'ends_on' => today()->subDay()]);
        $this->actingAs($officer)->get('/association/reports')->assertForbidden()->assertSee(__('portal.sub_expired'));
        $this->get('/association/subscription')->assertOk()->assertSee(__('portal.sub_expired'));
    }

    public function test_draft_locations_and_crop_seasons_need_sharing_permission(): void
    {
        [$group, $officer, $farmer, $member, $season] = $this->workspace();
        $season->update(['variety' => 'Private variety', 'status' => 'active']);
        $farm = $season->farmPlot->farm;
        $farm->update(['name' => 'Consent test farm', 'latitude' => 10.1234567, 'boundary' => ['type' => 'Polygon', 'coordinates' => [[[123, 10], [123.001, 10], [123.001, 10.001], [123, 10]]]]]);
        foreach (['/association', '/association/farms'] as $page) {
            $this->actingAs($officer)->get($page)->assertOk()->assertDontSee('Private variety')->assertDontSee('<polygon', false);
        }
        $this->get('/association/farms/'.$farm->id)->assertOk()->assertSee(__('portal.draft_withheld'))->assertDontSee('10.1234567')->assertDontSee('<polygon', false)->assertDontSee('Private variety');
        $farm->submit();
        $this->get('/association/farms/'.$farm->id)->assertOk()->assertSee('10.1234567')->assertSee('<polygon', false)->assertDontSee('Private variety');
        $this->get('/association/farms')->assertOk()->assertSee('<polygon', false)->assertDontSee('Private variety');
        $farm->forceFill(['status' => 'draft'])->save();
        $this->actingAs($farmer)->post('/farmer/profile/sharing/'.$member->id, ['share' => 1])->assertRedirect();
        $this->actingAs($officer)->get('/association/farms/'.$farm->id)->assertOk()->assertSee('10.1234567')->assertSee('Private variety');
        $this->get('/association/farms')->assertOk()->assertSee('Private variety');
    }

    public function test_peso_amounts_are_stored_as_exact_centavos(): void
    {
        [$group, $officer] = $this->workspace();
        $period = ['plan' => 'Manual', 'starts_on' => today()->addMonths(2)->toDateString(), 'ends_on' => today()->addMonths(3)->toDateString()];
        $this->actingAs($officer);
        $this->post('/association/subscription', $period + ['price_pesos' => '1234.5', 'payment_reference' => 'PESO'])->assertSessionHasNoErrors();
        $this->assertSame(123450, (int) Subscription::where('payment_reference', 'PESO')->sole()->price_centavos);
        $this->get('/association/subscription')->assertOk()->assertSee('₱1,234.50');
        foreach (['1.234', '-5', 'abc', '0'] as $index => $bad) {
            $this->post('/association/subscription', $period + ['price_pesos' => $bad, 'payment_reference' => 'BAD'.$index])->assertSessionHasErrors('price_pesos');
        }
        $this->assertSame(0, Subscription::where('payment_reference', 'like', 'BAD%')->count());
    }

    public function test_announcement_history_shows_only_own_messages(): void
    {
        [$group, $officer] = $this->workspace();
        [$otherGroup, $otherOfficer] = $this->workspace();
        $this->actingAs($otherOfficer)->post('/association/announcements', ['message' => 'Foreign meeting'])->assertSessionHasNoErrors();
        $this->actingAs($officer)->post('/association/announcements', ['message' => 'Irrigation meeting'])->assertSessionHasNoErrors();
        $this->get('/association/announcements')->assertOk()->assertSee('Irrigation meeting')->assertDontSee('Foreign meeting');
    }

    public function test_showcase_seeder_is_additive_idempotent_and_never_activates_or_shares_by_default(): void
    {
        $this->seed(AssociationPortalShowcaseSeeder::class);
        $group = Association::sole();
        $this->assertSame(0, $group->members()->whereNotNull('records_shared_at')->count());
        $this->assertFalse($group->subscribed());
        $this->assertSame(12, Farm::count());
        $this->assertSame(0, Farm::where('name', 'not like', '[DEMO]%')->count());
        $before = [User::count(), Farm::count(), Harvest::count(), Subscription::count()];
        $this->seed(AssociationPortalShowcaseSeeder::class);
        $this->assertSame($before, [User::count(), Farm::count(), Harvest::count(), Subscription::count()]);
    }

    public function test_charts_match_recorded_totals_with_consented_showcase_data(): void
    {
        putenv('PALAI_DEMO_SIMULATE_CONSENT=1');
        try {
            $this->seed(AssociationPortalShowcaseSeeder::class);
        } finally {
            putenv('PALAI_DEMO_SIMULATE_CONSENT');
        }
        $officer = User::whereEmail('portal.officer@example.test')->sole();
        Subscription::where('status', 'pending')->update(['status' => 'active']);
        $this->actingAs($officer);
        $portal = app(AssociationPortalService::class);
        $range = ['from' => today()->startOfMonth()->subMonths(5)->toDateString(), 'to' => today()->toDateString()];
        $monthly = collect($portal->monthly($officer, $range));
        $report = $portal->report($officer, $range);
        $this->assertCount(6, $monthly);
        $this->assertGreaterThan(0, $report['harvest_kg']);
        $this->assertEqualsWithDelta($report['harvest_kg'], $monthly->sum('kg'), 0.01);
        $this->assertEqualsWithDelta($report['revenue'], $monthly->sum('value'), 0.01);
        $this->assertEqualsWithDelta($report['cost'], $monthly->sum('cost'), 0.01);
        foreach (['', '/reports', '/farms', '/records', '/members', '/assistance'] as $path) {
            $this->actingAs($officer)->get('/association'.$path)->assertOk();
        }
    }

    private function mapData(string $path): array
    {
        $html = $this->get($path)->assertOk()->getContent();

        return preg_match('/data-ap-geo-data>(.*?)<\/script>/s', $html, $match) ? json_decode($match[1], true, flags: JSON_THROW_ON_ERROR) : ['features' => []];
    }

    public function test_map_data_uses_geojson_order_and_withholds_private_locations_and_seasons(): void
    {
        [$group, $officer, $farmer, $member, $season] = $this->workspace();
        [$otherGroup, $otherOfficer, $otherFarmer, $otherMember, $otherSeason] = $this->workspace();
        $boundary = fn ($lon) => ['type' => 'Polygon', 'coordinates' => [[[$lon, 9.034], [$lon + 0.001, 9.034], [$lon + 0.001, 9.035], [$lon, 9.034]]]];
        $season->update(['variety' => 'Private variety', 'status' => 'active']);
        $farm = $season->farmPlot->farm;
        $farm->update(['name' => '</script><b>Field', 'latitude' => 9.034, 'longitude' => 125.586, 'boundary' => $boundary(125.586)]);
        $foreign = $otherSeason->farmPlot->farm;
        $foreign->update(['name' => 'Foreign field', 'latitude' => 9.034, 'longitude' => 125.777, 'boundary' => $boundary(125.777)]);
        $foreign->forceFill(['status' => 'verified'])->save();
        $this->actingAs($officer);
        foreach (['/association', '/association/farms', '/association/farms/'.$farm->id] as $page) {
            $this->assertSame([], $this->mapData($page)['features']);
            $this->get($page)->assertDontSee('125.586');
        }
        $farm->submit();
        foreach (['/association', '/association/farms', '/association/farms/'.$farm->id] as $page) {
            $data = $this->mapData($page);
            $this->assertCount(1, $data['features']);
            $this->assertEquals([125.586, 9.034], $data['features'][0]['geometry']['coordinates'][0][0]);
            $this->assertSame('</script><b>Field', $data['features'][0]['properties']['name']);
            $this->assertSame(route('association.farms.show', $farm), $data['features'][0]['properties']['url']);
            $this->assertStringNotContainsString('Private variety', json_encode($data));
            $this->assertStringNotContainsString('125.777', json_encode($data));
        }
        $this->assertSame([], $this->mapData('/association/reports')['features']);
        $this->actingAs($farmer)->post('/farmer/profile/sharing/'.$member->id, ['share' => 1])->assertRedirect();
        $this->actingAs($officer);
        $this->assertStringContainsString('Private variety', $this->mapData('/association/farms')['features'][0]['properties']['season']);
        $this->assertCount(1, $this->mapData('/association/reports')['features']);
        $this->assertSame([], $this->mapData('/association/farms?status=verified')['features']);
    }

    public function test_satellite_layer_needs_complete_provider_settings(): void
    {
        [$group, $officer, $farmer, $member, $season] = $this->workspace();
        $season->farmPlot->farm->submit();
        $this->actingAs($officer);
        config(['maps.layers.hybrid' => [], 'maps.layers.satellite' => ['url' => 'https://tiles.example.test/{z}/{x}/{y}?key={key}', 'key' => null, 'attribution' => 'Example', 'max_zoom' => 19]]);
        $data = $this->mapData('/association/farms');
        $this->assertSame([['street'], 'street'], [array_keys($data['layers']), $data['initial']]);
        config(['maps.layers.satellite.key' => 'public key']);
        $this->assertSame('https://tiles.example.test/{z}/{x}/{y}?key=public%20key', $this->mapData('/association/farms')['layers']['satellite']['url']);
        config(['maps.layers.satellite.attribution' => null]);
        $this->assertArrayNotHasKey('satellite', $this->mapData('/association/farms')['layers']);
    }

    public function test_farm_previews_and_profiles_never_hold_withheld_locations(): void
    {
        [$group, $officer, $farmer, $member, $season] = $this->workspace();
        $season->update(['variety' => 'Private variety', 'status' => 'active']);
        $farm = $season->farmPlot->farm;
        $farm->update(['latitude' => 9.0341, 'longitude' => 125.5861, 'boundary' => ['type' => 'Polygon', 'coordinates' => [[[125.5861, 9.0341], [125.587, 9.0341], [125.587, 9.035], [125.5861, 9.0341]]]]]);
        $this->actingAs($officer);
        foreach (['/association/farms', '/association/farms?view=list', '/association/members/'.$member->id] as $page) {
            $this->get($page)->assertOk()->assertDontSee('data-ap-shot', false)->assertDontSee('125.5861')->assertDontSee('Private variety');
        }
        $farm->submit();
        foreach (['/association/farms', '/association/members/'.$member->id] as $page) {
            $this->get($page)->assertOk()->assertSee('data-ap-shot="'.$farm->id.'"', false)->assertDontSee('Private variety');
        }
        $this->assertNull($this->mapData('/association/farms')['features'][0]['properties']['estimate']);
    }

    public function test_record_filters_stay_inside_shared_records(): void
    {
        [$group, $officer, $farmer, $member, $season] = $this->workspace();
        $season->update(['variety' => 'Wet variety', 'planted_on' => '2025-06-10', 'status' => 'harvested']);
        $season->farmPlot->seasons()->create(['variety' => 'Dry variety', 'planted_on' => '2026-01-20', 'status' => 'active']);
        $this->actingAs($officer)->get('/association/records?season=wet-2025')->assertOk()->assertDontSee('Wet variety');
        $member->forceFill(['records_shared_at' => now()])->save();
        $this->get('/association/records?season=wet-2025')->assertOk()->assertSee('Wet variety')->assertDontSee('Dry variety');
        $this->get('/association/records?season=dry-2025')->assertOk()->assertSee('Dry variety')->assertDontSee('Wet variety');
        $this->get('/association/records?season_status=harvested&farm='.$season->farmPlot->farm_id)->assertOk()->assertSee('Wet variety')->assertDontSee('Dry variety');
        $this->get('/association/records?farm='.Farm::factory()->create(['name' => 'Foreign filter farm'])->id)->assertOk()->assertDontSee('Foreign filter farm')->assertSee(__('portal.no_matching_records'));
        $this->get('/association/records?season=wet-1')->assertSessionHasErrors('season');
        $this->assertSame(['dry-2025', 'wet-2025'], array_keys(app(AssociationPortalService::class)->seasonOptions($officer)));
    }

    public function test_geometry_update_only_moves_the_prototype_and_runs_once(): void
    {
        $previous = getenv('PALAI_DEMO_UPDATE_GEOMETRY');
        putenv('PALAI_DEMO_UPDATE_GEOMETRY=1');
        try {
            [, , , , $other] = $this->workspace();
            $this->seed(AssociationPrototypeSeeder::class);
            $farm = Farm::where('name', AssociationPrototypeSeeder::FARMS[0])->sole();
            $plot = $farm->plots()->orderBy('name')->first();
            $harvest = Harvest::whereHas('cropSeason', fn ($q) => $q->where('farm_plot_id', $plot->id))->first();
            $before = [Farm::orderBy('id')->get()->toArray(), Harvest::sum('quantity_kg'), Subscription::orderBy('id')->get()->toArray()];
            $this->seed(AssociationPrototypeGeometrySeeder::class);
            $this->assertEquals($before, [Farm::orderBy('id')->get()->toArray(), Harvest::sum('quantity_kg'), Subscription::orderBy('id')->get()->toArray()]);

            // Put one farm on an older, half-size outline, then bring it back.
            $foreign = $other->farmPlot->farm->fresh()->toArray();
            $kg = $harvest->quantity_kg;
            $status = $farm->status;
            $farm->forceFill(['boundary' => ['type' => 'Polygon', 'coordinates' => [[[125, 9], [125.001, 9], [125.001, 9.001], [125, 9]]]]])->save();
            $plot->update(['area_ha' => $plot->area_ha / 2]);
            $this->seed(AssociationPrototypeGeometrySeeder::class);
            $field = AssociationPrototypeSeeder::field(0);
            $this->assertEquals($field['farm']['boundary'], $farm->fresh()->boundary);
            $this->assertSame($status, $farm->fresh()->status);
            $this->assertEqualsWithDelta($kg * 2, $harvest->fresh()->quantity_kg, 6);
            $this->assertSame($foreign, $other->farmPlot->farm->fresh()->toArray());
            $verified = Farm::where('status', 'verified')->sum('area_ha');
            $this->assertSame((int) round($verified * 9900), (int) Subscription::where('status', 'pending')->sole()->price_centavos);
        } finally {
            putenv($previous === false ? 'PALAI_DEMO_UPDATE_GEOMETRY' : 'PALAI_DEMO_UPDATE_GEOMETRY='.$previous);
        }
    }

    public function test_program_draft_and_read_counts_on_announcements(): void
    {
        [$group, $officer, $farmer] = $this->workspace();
        $program = AssistanceProgram::create(['name' => 'Seed listing', 'description' => 'Text', 'eligibility' => 'Rice farmers', 'opens_on' => today(), 'closes_on' => today()->addDays(9)]);
        $this->actingAs($officer)->get('/association/assistance')->assertOk()->assertSee(route('association.announcements.index', ['program' => $program->id]));
        $this->get('/association/announcements?program='.$program->id)->assertOk()->assertSee('Seed listing')->assertSee('For: Rice farmers');
        $this->post('/association/announcements', ['message' => 'Seed listing is open'])->assertSessionHasNoErrors();
        $this->get('/association/announcements')->assertSee(__('portal.read_count', ['count' => 0]));
        $farmer->unreadNotifications->markAsRead();
        $this->get('/association/announcements')->assertSee(__('portal.read_count', ['count' => 1]));
    }

    public function test_prototype_seeder_builds_a_labelled_consistent_workspace_without_touching_other_rows(): void
    {
        [$existing, , , $member] = $this->workspace();
        $before = [$existing->fresh()->toArray(), $member->fresh()->toArray()];
        $this->seed(AssociationPrototypeSeeder::class);
        $this->assertSame($before, [$existing->fresh()->toArray(), $member->fresh()->toArray()]);
        $group = Association::where('name', AssociationPrototypeSeeder::ASSOCIATION)->sole();
        $officer = User::whereEmail('officer@bukidlikha.example.test')->sole();
        $portal = app(AssociationPortalService::class);
        $counts = $portal->counts($officer, $group);
        $this->assertSame([24, 4, 34, 7, 18], [$counts['active_members'], $counts['pending_members'], $counts['registered_farms'], $counts['review_farms'], $counts['verified_farms']]);
        $this->assertFalse($group->subscribed());
        $this->assertFalse(User::where('email', 'not like', '%example%')->exists());

        $this->actingAs($officer)->get('/association/reports')->assertForbidden();
        $this->get('/association')->assertOk()->assertSee(__('portal.prototype'))->assertSee(__('portal.map_simulated'))->assertSee('CC BY 4.0');
        // Three drafts belong to members who keep their records private.
        $features = $this->mapData('/association/farms')['features'];
        $this->assertCount(31, $features);
        foreach ($features as $feature) {
            foreach ($feature['geometry']['coordinates'][0] as [$longitude, $latitude]) {
                $this->assertEqualsWithDelta(125.584, $longitude, 0.015);
                $this->assertEqualsWithDelta(9.034, $latitude, 0.01);
            }
        }

        $applicant = $group->members()->where('status', 'pending')->first();
        $this->post('/association/members/'.$applicant->id, ['status' => 'active'])->assertSessionHasNoErrors();
        $this->assertSame('active', $applicant->fresh()->status->value);
        $farm = Farm::visibleTo($officer)->where('status', 'submitted')->first();
        $this->post('/association/farms/'.$farm->id.'/review', ['status' => 'verified', 'snapshot' => $portal->farmSnapshot($farm)])->assertSessionHasNoErrors();
        $this->assertSame('verified', $farm->fresh()->status->value);

        $admin = User::whereEmail('admin@bukidlikha.example.test')->sole();
        $this->actingAs($admin)->post('/admin/associations/payments/'.$group->subscriptions()->where('status', 'pending')->sole()->id.'/confirm')->assertRedirect();
        $this->actingAs($officer)->get('/association/reports')->assertOk();
        $this->get('/association/reports/export')->assertDownload('palai-simulated.csv');
        $csv = $this->get('/association/reports/summary-export')->assertDownload('palai-association-summary-simulated.csv')->streamedContent();
        $this->assertStringContainsString('harvest_kg,'.$portal->report($officer, [])['harvest_kg'], $csv);
        $sharing = $portal->sharingUserIds($officer);
        $expected = Harvest::whereHas('cropSeason.farmPlot.farm', fn ($q) => $q->whereIn('user_id', $sharing))->sum('quantity_kg');
        $this->assertEquals($expected, $portal->report($officer, [])['harvest_kg']);
        $this->assertGreaterThan($expected, Harvest::sum('quantity_kg'));
        $this->post('/association/announcements', ['message' => 'Canal meeting'])->assertSessionHasNoErrors();
        $farmer = User::whereEmail('rosalinda.magbanlag@bukidlikha.example.test')->sole();
        $this->actingAs($farmer)->get('/notifications')->assertOk()->assertSee('Canal meeting');

        $totals = [User::count(), Farm::count(), Harvest::count(), Subscription::count()];
        $this->seed(AssociationPrototypeSeeder::class);
        $this->assertSame($totals, [User::count(), Farm::count(), Harvest::count(), Subscription::count()]);
    }

    public function test_geometry_rewrite_refuses_without_explicit_opt_in(): void
    {
        $previous = getenv('PALAI_DEMO_UPDATE_GEOMETRY');
        putenv('PALAI_DEMO_UPDATE_GEOMETRY');
        try {
            $this->expectException(\LogicException::class);
            $this->expectExceptionMessage('PALAI_DEMO_UPDATE_GEOMETRY=1');
            (new AssociationPrototypeGeometrySeeder)->run();
        } finally {
            putenv($previous === false ? 'PALAI_DEMO_UPDATE_GEOMETRY' : 'PALAI_DEMO_UPDATE_GEOMETRY='.$previous);
        }
    }

    public function test_invalid_historical_geometry_and_coordinates_fail_safely(): void
    {
        $map = app(AssociationMapService::class);
        foreach ([['type' => 'Polygon', 'coordinates' => 1], ['type' => 'Polygon', 'coordinates' => 'invalid']] as $boundary) {
            $this->assertNull($map->area($boundary));
            $this->assertSame(['type' => 'Point', 'coordinates' => [125.0, 9.0]], $map->geometry($boundary, 9, 125));
        }
        foreach ([['bad', 125], [91, 125], [9, 181], [INF, 125], [9, null]] as [$lat, $lng]) {
            $this->assertNull($map->geometry(null, $lat, $lng));
            $this->assertNull($map->project([['boundary' => null, 'latitude' => $lat, 'longitude' => $lng]]));
        }
        [$group, $officer, $farmer, $member, $season] = $this->workspace();
        $farm = $season->farmPlot->farm;
        $farm->forceFill(['status' => 'submitted', 'boundary' => ['type' => 'Polygon', 'coordinates' => 1]])->save();
        $this->actingAs($officer)->get('/association/farms/'.$farm->id)->assertOk();
        $this->post('/association/farms/'.$farm->id.'/review', ['status' => 'verified', 'snapshot' => app(AssociationPortalService::class)->farmSnapshot($farm)])->assertSessionHasErrors('boundary');
        $this->assertSame('submitted', $farm->fresh()->status->value);
    }

    public function test_generated_demo_boundaries_do_not_claim_external_dataset_provenance(): void
    {
        $this->seed(AssociationPortalDemoSeeder::class);
        $officer = User::whereEmail('portal.officer@example.test')->sole();
        $this->actingAs($officer)->get('/association')->assertOk()
            ->assertSee(__('portal.map_synthetic_note'))->assertDontSee('Fields of The World');
    }
}
