<?php

namespace Tests\Feature;

use App\Models\AssistanceApplication;
use App\Models\AssistanceProgram;
use App\Models\Association;
use App\Models\AssociationMember;
use App\Models\AuditLog;
use App\Models\Expense;
use App\Models\Harvest;
use App\Models\IncomeLossReport;
use App\Models\Role;
use App\Models\User;
use App\Services\AdminReportService;
use App\Services\AgriculturalMonitoringService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setDate(2026, 4, 30)->setTime(12, 0));
        $this->actingAs(User::factory()->create(['role_id' => Role::whereName('admin')->sole()->id]));
    }

    private function csv(string $query, string $type): array
    {
        $name = $type === 'membership' ? 'palai-membership-2026-04-30.csv' : "palai-$type-2026-01-01-to-2026-04-30.csv";
        $response = $this->get('/admin/reports/export?'.$query)->assertOk()->assertDownload($name)->assertHeader('Cache-Control', 'no-store, private');
        $content = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);
        $stream = fopen('php://memory', 'r+');
        fwrite($stream, substr($content, 3));
        rewind($stream);
        $rows = [];
        while (($row = fgetcsv($stream, 0, ',', '"', '')) !== false) {
            $rows[] = $row;
        }
        fclose($stream);

        return [$rows, $content];
    }

    private function group(string $name, int $count, int $kg, int $money): void
    {
        $a = Association::factory()->create(['municipality' => $name, 'province' => 'Cebu']);
        for ($i = 0; $i < $count; $i++) {
            $harvest = Harvest::factory()->create(['quantity_kg' => $kg, 'harvested_on' => $i ? today() : today()->startOfYear()]);
            $season = $harvest->cropSeason;
            $user = $season->farmPlot->farm->user_id;
            AssociationMember::factory()->create(['association_id' => $a->id, 'user_id' => $user, 'status' => 'active']);
            Expense::factory()->create(['crop_season_id' => $season->id, 'amount_centavos' => $money]);
            $base = ['crop_season_id' => $season->id, 'user_id' => $user, 'claimed_centavos' => $money];
            IncomeLossReport::factory()->create($base + ['status' => $i ? 'rejected' : 'verified', 'verified_centavos' => $i ? null : $money - 1]);
            IncomeLossReport::factory()->create($base + ['status' => 'draft']);
        }
    }

    public function test_production_matches_monitoring_and_withholds_small_rows_and_totals(): void
    {
        $this->group('Bogo', 3, 10, 10025);
        $this->group('Toledo', 2, 4321, 765432);
        $page = $this->get('/admin/reports?province=Cebu')->assertOk()->assertSee('₱300.75')->assertDontSee('8642')->assertDontSee('8,642')->assertDontSee('15,308.64')->assertDontSee('1530864');
        $report = $page->viewData('report');
        $this->assertEquals(['label' => 'Bogo, Cebu', 'farmers' => 3, 'farms' => 3, 'area' => 6, 'harvest' => 30, 'expenses' => 30075], $report['rows'][0]);
        foreach (['harvest', 'expenses'] as $key) {
            $this->assertSame('Withheld', $report['rows'][1][$key]);
            $this->assertSame('Withheld', $report['totals'][$key]);
        }
        $raw = app(AgriculturalMonitoringService::class)->productionRows(['province' => 'Cebu'], today()->startOfYear(), today());
        $monitor = $this->get('/admin/monitoring?province=Cebu')->assertOk()->viewData('period');
        $this->assertEquals(8672, $monitor['harvest']);
        $this->assertEquals(1560939, $monitor['expenses']);
        foreach (['harvest', 'expenses'] as $key) {
            $this->assertEquals($monitor[$key], array_sum(array_column($raw, $key)));
        }
        [$rows,$csv] = $this->csv('province=Cebu', 'production');
        $this->assertSame(['Bogo, Cebu', '3', '3', '6', '30', '300.75', '2026-01-01', '2026-04-30'], $rows[1]);
        $this->assertSame(['Toledo, Cebu', '2', '2', '4', 'Withheld', 'Withheld', '2026-01-01', '2026-04-30'], $rows[2]);
        $this->assertSame(['Total', '5', '5', '10', 'Withheld', 'Withheld', '2026-01-01', '2026-04-30'], $rows[3]);
        foreach (['8642', '15308.64', '15609.39'] as $secret) {
            $this->assertStringNotContainsString($secret, $csv);
        }
        $audit = AuditLog::whereAction('ReportExported')->sole();
        $this->assertSame('production', $audit->context['type']);
        $this->assertEquals($report['filters'], $audit->context['filters']);
        $this->get('/admin/reports?municipality=Bogo')->assertViewHas('report', fn ($r) => count($r['rows']) === 1 && $r['totals']['expenses'] === 30075);
    }

    public function test_losses_count_distinct_farmers_and_verified_amounts(): void
    {
        $this->group('Bogo', 3, 10, 10025);
        $this->group('Toledo', 2, 4321, 765432);
        $r = IncomeLossReport::where('status', 'verified')->latest('id')->first();
        IncomeLossReport::factory()->create(['crop_season_id' => $r->crop_season_id, 'user_id' => $r->user_id, 'status' => 'returned', 'claimed_centavos' => 100]);
        $page = $this->get('/admin/reports?type=losses')->assertOk()->assertSee('₱100.24')->assertDontSee('7,654.31')->assertDontSee('15,309.64');
        $report = $page->viewData('report');
        $this->assertSame(['label' => 'Bogo, Cebu', 'farmers' => 3, 'reports' => 3, 'verified_reports' => 1, 'claimed' => 30075, 'verified' => 10024], $report['rows'][0]);
        $this->assertSame('Withheld', $report['totals']['claimed']);
        $this->assertSame('Withheld', $report['totals']['verified']);
        [$rows,$csv] = $this->csv('type=losses', 'losses');
        $this->assertSame(['Bogo, Cebu', '3', '3', '1', '300.75', '100.24', '2026-01-01', '2026-04-30'], $rows[1]);
        $this->assertSame(['Toledo, Cebu', '2', '3', '1', 'Withheld', 'Withheld', '2026-01-01', '2026-04-30'], $rows[2]);
        $this->assertSame(['Total', '5', '6', '2', 'Withheld', 'Withheld', '2026-01-01', '2026-04-30'], $rows[3]);
        $this->assertStringNotContainsString('7654.31', $csv);
        $this->assertStringNotContainsString('15309.64', $csv);
    }

    public function test_assistance_statuses_period_and_formula_safety(): void
    {
        $p = AssistanceProgram::factory()->create(['name' => 'Niño']);
        foreach (['submitted', 'under_review', 'approved', 'rejected', 'withdrawn', 'draft'] as $status) {
            AssistanceApplication::factory()->create(['assistance_program_id' => $p->id, 'status' => $status, 'submitted_at' => today()->endOfDay()]);
        }
        AssistanceApplication::factory()->create(['assistance_program_id' => $p->id, 'status' => 'submitted', 'submitted_at' => today()->startOfYear()->subSecond()]);
        $names = ['=x', ' +x', '-x', '  @x', " \tx", " \rx"];
        foreach ($names as $name) {
            AssistanceProgram::factory()->create(['name' => $name]);
        }
        $query = 'type=assistance&province=ignored';
        $page = $this->get('/admin/reports?'.$query)->assertOk()->assertDontSee('name="province"', false);
        $this->assertSame(['label' => 'Total', 'submitted' => 1, 'under_review' => 1, 'approved' => 1, 'rejected' => 1, 'total' => 4], $page->viewData('report')['totals']);
        [$rows] = $this->csv($query, 'assistance');
        foreach ($names as $name) {
            $this->assertContains("'".$name, array_column($rows, 0));
        }
        $this->assertContains(['Niño', '1', '1', '1', '1', '4', '2026-01-01', '2026-04-30'], $rows);
        $this->assertArrayNotHasKey('province', AuditLog::whereAction('ReportExported')->sole()->context['filters']);
    }

    public function test_membership_as_of_today_and_validation(): void
    {
        $a = Association::factory()->create(['name' => 'North', 'municipality' => 'Bogo', 'province' => 'Cebu']);
        foreach (['active', 'pending', 'suspended', 'officer'] as $status) {
            AssociationMember::factory()->create(['association_id' => $a->id, 'position' => $status === 'officer' ? 'officer' : 'member', 'status' => $status === 'officer' ? 'active' : $status]);
        }
        $this->get('/admin/reports?type=membership')->assertOk()->assertDontSee('name="from"', false)
            ->assertViewHas('report', fn ($r) => $r['rows'] === [['label' => 'North · Bogo, Cebu', 'active' => 1, 'pending' => 1, 'officers' => 1]]);
        [$rows] = $this->csv('type=membership', 'membership');
        $this->assertSame(['North · Bogo, Cebu', '1', '1', '1'], $rows[1]);
        $this->assertSame(['Total', '1', '1', '1'], $rows[2]);
        $this->get('/admin/reports/export?type=invalid')->assertRedirect('/admin/reports')->assertSessionHasErrors('type');
        $this->get('/admin/reports?from=2026-04-01&to=2026-03-01')->assertSessionHasErrors('to');
        $this->assertSame(1, AuditLog::whereAction('ReportExported')->count());
    }

    public function test_total_cards_match_the_report_and_withhold_the_same_values(): void
    {
        $this->group('Bogo', 3, 10, 10025);
        $this->group('Toledo', 2, 4321, 765432);
        foreach (['type=production' => 2, 'type=losses' => 2, 'type=membership' => 0, 'type=production&municipality=Bogo' => 0] as $query => $withheld) {
            $page = $this->get('/admin/reports?'.$query)->assertOk();
            $report = $page->viewData('report');
            preg_match('/<section[^>]*data-report-totals.*?<\/section>/s', $page->getContent(), $cards);
            preg_match_all('/<strong[^>]*>(.*?)<\/strong>/s', $cards[0], $shown);
            $expected = array_map(fn ($key) => app(AdminReportService::class)->format($key, $report['totals'][$key]), array_slice($report['columns'], 1));
            $this->assertSame($expected, $shown[1], $query);
            $this->assertSame($withheld, substr_count($cards[0], 'Withheld'), $query);
        }
        $this->get('/admin/reports?type=assistance')->assertOk()->assertDontSee('data-report-totals', false);
    }
}
