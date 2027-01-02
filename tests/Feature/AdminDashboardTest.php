<?php

namespace Tests\Feature;

use App\Models\AssistanceApplication;
use App\Models\AssistanceProgram;
use App\Models\AssociationMember;
use App\Models\CropSeason;
use App\Models\Farm;
use App\Models\FarmPlot;
use App\Models\Harvest;
use App\Models\IncomeLossReport;
use App\Models\InfoMaterial;
use App\Models\Role;
use App\Models\User;
use App\Services\AdminOverviewService;
use App\Services\AgriculturalMonitoringService;
use App\Services\AuditLogService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    private const MONTHS = ['2025-04', '2025-05', '2025-06', '2025-07', '2025-08', '2025-09', '2025-10', '2025-11', '2025-12', '2026-01', '2026-02', '2026-03'];

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setDate(2026, 3, 15)->setTime(12, 0));
        $this->admin = User::factory()->create(['role_id' => Role::whereName('admin')->sole()->id]);
        $this->actingAs($this->admin);
    }

    public function test_empty_overview(): void
    {
        $this->get('/admin')->assertOk()->assertSee(__('admin.no_harvest'))->assertSee(__('admin.no_loss'))
            ->assertViewHas('farmers', 0)->assertViewHas('oldest', null)->assertViewHas('harvest', fn ($months) => array_keys($months) === self::MONTHS && array_sum($months) === 0);
    }

    public function test_area_and_period_match_monitoring(): void
    {
        $farm = Farm::factory()->create(['status' => 'verified', 'area_ha' => 4.5]);
        Farm::factory()->create(['user_id' => $farm->user_id]);
        $plot = FarmPlot::factory()->create(['farm_id' => $farm->id, 'area_ha' => 1.25]);
        $season = CropSeason::factory()->create(['farm_plot_id' => $plot->id]);
        CropSeason::factory()->create(['farm_plot_id' => $plot->id]);
        $second = FarmPlot::factory()->create(['farm_id' => $farm->id, 'area_ha' => 1.25]);
        foreach (['active', 'harvested'] as $state) {
            CropSeason::factory()->create(['farm_plot_id' => $second->id, 'status' => $state]);
        }
        $from = today()->startOfMonth()->subMonths(11);
        foreach ([$from, today(), today()->addDay(), $from->copy()->subDay()] as $date) {
            Harvest::factory()->create(['crop_season_id' => $season->id, 'harvested_on' => $date, 'quantity_kg' => 1250.25]);
            IncomeLossReport::factory()->create(['crop_season_id' => $season->id, 'occurred_on' => $date, 'status' => 'submitted']);
        }
        IncomeLossReport::factory()->create(['crop_season_id' => $season->id, 'status' => 'draft']);
        $service = app(AgriculturalMonitoringService::class);
        $current = $service->currentStatus([]);
        $this->assertSame(6.5, $current['area']);
        $this->assertSame(4.5, $current['verified']);
        $this->assertSame(2.5, $current['active']);
        $this->assertSame(1, $current['farmers']);
        $this->assertSame(2, $current['farms']);
        $this->assertEquals(['draft' => 1, 'verified' => 1], $current['statuses']);
        $harvest = $service->harvestByMonth([], $from, today());
        $losses = $service->lossesByCause([], $from, today());
        $this->assertSame(array_replace(array_fill_keys(self::MONTHS, 0), ['2025-04' => 1250.25, '2026-03' => 1250.25]), $harvest);
        $this->assertSame(['Storm' => 2], $losses);
        $this->get('/admin')->assertOk()->assertViewHas('current', $current)->assertViewHas('harvest', $harvest)->assertViewHas('losses', $losses)->assertSee('1,250.25')->assertSee('2.50 ha');
    }

    public function test_mixed_records_and_decisions(): void
    {
        $program = AssistanceProgram::factory()->create(['closes_on' => today()]);
        AssistanceProgram::factory()->create(['opens_on' => today()->addDay()]);
        AssistanceProgram::factory()->create(['opens_on' => today()->subWeek(), 'closes_on' => today()->subDay()]);
        foreach (['submitted', 'under_review', 'withdrawn', 'submitted'] as $i => $state) {
            $case = AssistanceApplication::factory()->create(['assistance_program_id' => $program->id, 'status' => $state, 'submitted_at' => today()->subDays($i)]);
        }
        $loss = IncomeLossReport::factory()->create(['status' => 'under_review']);
        $member = AssociationMember::factory()->create(['status' => 'active', 'user_id' => $case->user_id]);
        AssociationMember::factory()->create(['association_id' => $member->association_id, 'status' => 'active', 'position' => 'officer', 'user_id' => User::factory()->create(['role_id' => Role::whereName('association')->sole()->id])->id]);
        foreach (['published', 'archived', 'draft'] as $status) {
            InfoMaterial::factory()->create(['status' => $status, 'author_id' => $this->admin->id]);
        }
        foreach (['approved', 'returned', 'approved', 'rejected', 'approved', 'verified', 'under_review'] as $state) {
            $isLoss = in_array($state, ['returned', 'verified']);
            app(AuditLogService::class)->record($isLoss ? 'LossReportReviewed' : 'ApplicationReviewed', $isLoss ? $loss->id : $case->id, $this->admin->id, ['state' => $state]);
        }
        $this->get('/admin')->assertOk()->assertViewHas('farmers', 5)->assertViewHas('members', 1)->assertViewHas('associations', 1)
            ->assertViewHas('programs', 1)->assertViewHas('materials', 1)->assertViewHas('oldest', fn ($oldest) => $oldest->id === $case->id)
            ->assertViewHas('queues', ['applications' => ['submitted' => 2, 'under_review' => 1], 'income-loss' => ['submitted' => 0, 'under_review' => 1]])
            ->assertViewHas('decisions', fn ($logs) => $logs->pluck('context.state')->all() === ['verified', 'approved', 'rejected', 'approved', 'returned', 'approved'] && $logs->every(fn ($log) => filled($log->detail)))
            ->assertSee(route('admin.applications.index', ['status' => 'submitted']))->assertDontSee('Seed replacement');
    }

    public function test_constant_query_count(): void
    {
        $count = function () {
            DB::flushQueryLog();
            DB::enableQueryLog();
            app(AdminOverviewService::class)->summary();
            DB::disableQueryLog();

            return count(DB::getQueryLog());
        };
        Harvest::factory()->create();
        $one = $count();
        Harvest::factory()->count(9)->create();
        $this->assertSame($one, $count());
    }
}
