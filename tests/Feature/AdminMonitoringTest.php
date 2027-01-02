<?php

namespace Tests\Feature;

use App\Models\Advisory;
use App\Models\Association;
use App\Models\AssociationMember;
use App\Models\CropSeason;
use App\Models\DiseaseAssessment;
use App\Models\Expense;
use App\Models\Farm;
use App\Models\FarmPlot;
use App\Models\Harvest;
use App\Models\IncomeLossReport;
use App\Models\Role;
use App\Models\User;
use App\Services\AgriculturalMonitoringService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminMonitoringTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setDate(2026, 4, 30)->setTime(12, 0));
        $this->actingAs(User::factory()->create(['role_id' => Role::whereName('admin')->sole()->id]));
    }

    private function assign(Farm $farm, string $province, string $town): void
    {
        $association = Association::factory()->create(['province' => $province, 'municipality' => $town]);
        AssociationMember::factory()->create(['association_id' => $association->id, 'user_id' => $farm->user_id, 'status' => 'active']);
    }

    public function test_exact_totals_with_multiple_plots_and_duplicate_memberships(): void
    {
        $farm = Farm::factory()->create(['name' => 'North field', 'area_ha' => 6, 'status' => 'verified', 'latitude' => 10.9876543, 'longitude' => 123.5678912, 'boundary' => ['private-boundary']]);
        $this->assign($farm, 'Cebu', 'Bogo');
        $this->assign($farm, 'Leyte', 'Ormoc');
        $active = FarmPlot::factory()->create(['farm_id' => $farm->id, 'area_ha' => 2.5]);
        $season = CropSeason::factory()->create(['farm_plot_id' => $active->id, 'variety' => 'Jasmine']);
        $plot = FarmPlot::factory()->create(['farm_id' => $farm->id, 'area_ha' => 2]);
        $done = CropSeason::factory()->create(['farm_plot_id' => $plot->id, 'status' => 'harvested', 'ended_on' => today(), 'planted_on' => today()->subYear()]);
        CropSeason::factory()->create(['farm_plot_id' => $plot->id, 'status' => 'harvested', 'ended_on' => today()]);
        foreach ([today()->startOfYear(), today()] as $day) {
            Harvest::factory()->create(['crop_season_id' => $done->id, 'quantity_kg' => 125.5, 'harvested_on' => $day]);
            Expense::factory()->create(['crop_season_id' => $done->id, 'amount_centavos' => 60525, 'spent_on' => $day]);
            IncomeLossReport::factory()->create(['crop_season_id' => $done->id, 'status' => 'submitted', 'occurred_on' => $day]);
            $assessment = DiseaseAssessment::factory()->create(['crop_season_id' => $done->id, 'status' => 'completed', 'completed_at' => $day->copy()->endOfDay()]);
            Advisory::factory()->create(['disease_assessment_id' => $assessment->id, 'severity' => 'warning']);
        }
        foreach ([['queued', 'warning', today()], ['completed', 'none', today()], ['completed', 'warning', today()->subYear()]] as [$state,$severity,$date]) {
            $a = DiseaseAssessment::factory()->create(['crop_season_id' => $season->id, 'status' => $state, 'completed_at' => $date]);
            Advisory::factory()->create(['disease_assessment_id' => $a->id, 'severity' => $severity]);
        }
        $page = $this->get('/admin/monitoring')->assertOk()->assertSee('₱1,210.50')->assertSee('125.50 kg/ha')
            ->assertSee(route('admin.farmers.show', $farm->user_id))->assertSee(__('health.disclaimer'))
            ->assertDontSee('10.9876543')->assertDontSee('123.5678912')->assertDontSee('private-boundary')
            ->assertDontSee('reports/export')->assertDontSee('window.print')->assertSee(route('admin.reports.index'));
        $this->assertEquals(['farmers' => 1, 'farms' => 1, 'statuses' => ['verified' => 1], 'area' => 6, 'verified' => 6, 'active' => 2.5], $page->viewData('current'));
        $this->assertEquals(['Jasmine' => 1], $page->viewData('varieties'));
        $period = $page->viewData('period');
        $this->assertEquals(['harvest' => 251, 'expenses' => 121050, 'yield' => 125.5, 'warnings' => 1, 'losses' => ['Storm' => 2],
            'trend' => ['2026-01' => 125.5, '2026-02' => 0, '2026-03' => 0, '2026-04' => 125.5]], $period);
        $this->assertEquals([['province' => 'Cebu', 'municipality' => 'Bogo', 'farmers' => 1, 'farms' => 1, 'area' => 6, 'active' => 2.5, 'harvest' => 251, 'expenses' => 121050]], $page->viewData('rows'));
        $year = app(AgriculturalMonitoringService::class)->periodSummary([], today()->startOfMonth()->subMonths(11), today());
        $this->get('/admin')->assertOk()->assertViewHas('current', $page->viewData('current'))->assertViewHas('harvest', $year['trend'])->assertViewHas('losses', $year['losses']);
        $one = $this->get('/admin/monitoring?from=2026-04-30&to=2026-04-30')->assertOk();
        $this->assertSame(125.5, $one->viewData('period')['harvest']);
        $this->assertSame(60525, $one->viewData('period')['expenses']);
        $this->assertEquals(1, $one->viewData('period')['warnings']);
        $this->assertSame($page->viewData('rows'), $one->viewData('rows'));
    }

    public function test_location_status_and_unassigned(): void
    {
        $harvest = Harvest::factory()->create();
        $farm = $harvest->cropSeason->farmPlot->farm;
        $this->assign($farm, 'Cebu', 'Bogo');
        $second = Farm::factory()->create(['status' => 'verified']);
        $this->assign($second, ' Cebu ', ' bOgO ');
        $other = Harvest::factory()->create(['quantity_kg' => 55]);
        $rows = $this->get('/admin/monitoring')->assertOk()->viewData('rows');
        $this->assertCount(2, $rows);
        $this->assertEquals(2, collect($rows)->firstWhere('municipality', 'Bogo')['farmers']);
        $this->get('/admin/monitoring?province=Cebu&municipality=Bogo&farm_status=draft')->assertOk()
            ->assertViewHas('farms', fn ($items) => $items->total() === 1 && $items->first()->id === $farm->id)
            ->assertViewHas('period', fn ($period) => $period['harvest'] == 10 && $period['yield'] === null);
        $this->get('/admin/monitoring?unassigned=1')->assertOk()->assertSee(__('common.unknown'))
            ->assertViewHas('rows', fn ($rows) => count($rows) === 1 && $rows[0]['harvest'] == 55 && $rows[0]['active'] == 1);
        $this->get('/admin/monitoring?farm_status=returned')->assertOk()->assertSee(__('admin.insufficient'))->assertSee(__('admin.no_harvest'));
    }

    public function test_dates_filters_and_yearly_trend(): void
    {
        Association::factory()->create(['province' => 'Cebu', 'municipality' => 'Bogo']);
        Association::factory()->create(['province' => 'Leyte', 'municipality' => 'Ormoc']);
        foreach (['province=Cebu&municipality=Ormoc' => 'municipality', 'province=Cebu&unassigned=1' => 'unassigned', 'unassigned=2' => 'unassigned', 'farm_status=unknown' => 'farm_status', 'from=2021-04-29' => 'to', 'to=2026-05-01' => 'to', 'from=2026-04-01&to=2026-03-01' => 'to', 'from=2026-02-30' => 'from'] as $query => $field) {
            $this->get('/admin/monitoring?'.$query)->assertRedirect('/admin/monitoring')->assertSessionHasErrors($field);
        }
        Harvest::factory()->create();
        $this->get('/admin/monitoring?from=2021-04-30')->assertOk()->assertViewHas('period', fn ($period) => $period['trend'] == [2021 => 0, 2022 => 0, 2023 => 0, 2024 => 0, 2025 => 0, 2026 => 10]);
        $this->get('/admin/monitoring?from=2024-05-01')->assertOk()->assertViewHas('period', fn ($period) => count($period['trend']) === 24);
    }

    public function test_pagination_and_access(): void
    {
        Farm::factory()->count(26)->create();
        $this->get('/admin/monitoring?farm_status=draft')->assertOk()->assertViewHas('farms', fn ($items) => count($items) === 25 && str_contains($items->nextPageUrl(), 'farm_status=draft'));
        foreach (['farmer', 'association'] as $role) {
            $user = User::factory()->create(['role_id' => Role::whereName($role)->sole()->id]);
            if ($role === 'association') {
                AssociationMember::factory()->create(['user_id' => $user->id, 'position' => 'officer', 'status' => 'active']);
            }
            $this->actingAs($user)->get('/admin/monitoring')->assertForbidden();
        }
    }

    public function test_municipalities_use_cards_until_there_are_more_than_six(): void
    {
        for ($i = 1; $i <= 7; $i++) {
            $farm = Farm::factory()->create();
            $this->assign($farm, 'Cebu', "Town $i");
            $page = $this->get('/admin/monitoring')->assertOk()->assertSee("Town $i, Cebu");
            $this->assertSame($i > 6 ? 0 : $i, substr_count($page->getContent(), 'class="association town"'));
        }
    }

    public function test_yearly_trend_has_no_monthly_figures(): void
    {
        Harvest::factory()->create();
        $this->get('/admin/monitoring')->assertSee(__('admin.best'));
        $this->get('/admin/monitoring?from=2021-04-30')->assertDontSee(__('admin.best'))->assertDontSee(__('admin.average'));
    }
}
