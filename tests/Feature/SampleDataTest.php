<?php

namespace Tests\Feature;

use App\Models\AssistanceApplication;
use App\Models\AssistanceProgram;
use App\Models\Association;
use App\Models\AuditLog;
use App\Models\Harvest;
use App\Models\Role;
use App\Models\User;
use App\Services\AdminOverviewService;
use App\Services\AgriculturalMonitoringService;
use App\Services\SampleData;
use App\Services\SamplePeople;
use Database\Seeders\SampleFarmerSeeder;
use Database\Seeders\TandagAssociationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SampleDataTest extends TestCase
{
    use RefreshDatabase;

    private const TABLES = ['users', 'associations', 'association_members', 'farms', 'farm_plots', 'crop_seasons', 'harvests', 'expenses', 'income_loss_reports',
        'assistance_programs', 'assistance_applications', 'info_materials', 'notifications', 'audit_logs'];

    public function test_all_sample_farmers_have_distinct_names_and_non_deliverable_gmail_contacts(): void
    {
        $people = collect(range(1, 750))->map(fn ($number) => SamplePeople::farmer($number));
        $this->assertCount(750, $people->map(fn ($person) => strtolower(explode(' ', $person['name'])[0]))->unique());
        $this->assertCount(750, $people->pluck('email')->unique());
        $this->assertTrue($people->every(fn ($p) => str_ends_with($p['email'], '@gmail.com') && (new User($p))->routeNotificationForMail() === null));
        $real = User::factory()->create(['email' => 'real.farmer@gmail.com']);
        $this->assertSame($real->email, $real->routeNotificationForMail());
        $this->assertFalse(SampleData::present());
    }

    private function counts(): array
    {
        return collect(self::TABLES)->mapWithKeys(fn ($table) => [$table => DB::table($table)->count()])->all();
    }

    private function seedBatches(int $batches): void
    {
        $seeder = new SampleFarmerSeeder;
        $seeder->batches = $batches;
        $seeder->run();
    }

    public function test_sample_data_can_be_added_once_and_removed(): void
    {
        Storage::fake('local');
        $this->travelTo(now()->setDate(2027, 1, 2)->setTime(9, 30));
        $admin = User::factory()->create(['role_id' => Role::whereName('admin')->sole()->id]);
        $program = AssistanceProgram::factory()->create();
        $real = AssistanceApplication::factory()->create(['assistance_program_id' => $program->id, 'status' => 'submitted']);
        Harvest::factory()->create(['harvested_on' => today()]);
        $this->seed(TandagAssociationSeeder::class);
        $before = $this->counts();
        $this->actingAs($admin)->get('/admin')->assertOk()->assertDontSee(__('admin.sample'));

        $this->seedBatches(1);
        $this->assertSame('2027-01-02 09:30:00', now()->toDateTimeString());
        $first = $this->counts();
        $this->assertSame(272, $first['users'] - $before['users']);
        $known = DB::table('users')->orderBy('id')->get();

        $this->seedBatches(2);
        $this->assertEquals($known, DB::table('users')->orderBy('id')->limit($known->count())->get());
        $this->assertSame(500, User::whereIn('id', SampleData::farmerIds())->distinct()->count('name'));
        $after = $this->counts();
        $this->assertSame($first['assistance_programs'], $after['assistance_programs']);
        $this->assertSame(522, $after['users'] - $before['users']);
        $this->seedBatches(2);
        $this->assertSame($after, $this->counts());

        foreach (Association::withCount(['members' => fn ($q) => $q->where('position', 'member')])->get() as $group) {
            $this->assertGreaterThanOrEqual(12, $group->members_count);
            $this->assertLessThanOrEqual(40, $group->members_count);
        }
        foreach (self::TABLES as $table) {
            $this->assertSame(0, DB::table($table)->where('created_at', '>', now())->count(), $table);
        }
        foreach (['harvests' => 'harvested_on', 'expenses' => 'spent_on', 'crop_seasons' => 'planted_on', 'income_loss_reports' => 'occurred_on'] as $table => $column) {
            $this->assertSame(0, DB::table($table)->whereDate($column, '>', today())->count(), $table);
        }
        $people = User::whereIn('id', SampleData::farmerIds())->get();
        $this->assertSame(500, $people->unique('phone')->count());
        $this->assertTrue($people->every(fn ($user) => str_starts_with($user->phone, '+63900') && ! preg_match('/sample|example/i', $user->email)));
        $this->assertSame(1, $people->countBy(fn ($user) => explode(' ', $user->name)[0])->max());
        $this->assertSame(0, AuditLog::where('actor_id', $admin->id)->count());

        $summary = app(AdminOverviewService::class)->summary();
        $this->assertCount(12, array_filter($summary['harvest']));
        $this->assertCount(6, $summary['losses']);
        $this->assertSame(120, array_sum($summary['losses']));
        $this->assertSame(['applications' => ['submitted' => 9, 'under_review' => 4], 'income-loss' => ['submitted' => 6, 'under_review' => 6]], $summary['queues']);
        $this->assertCount(6, $summary['decisions']);
        $this->assertCount(5, $summary['largest']);
        $period = app(AgriculturalMonitoringService::class)->periodSummary([], today()->startOfMonth()->subMonths(11), today());
        $this->assertEquals($period['trend'], $summary['harvest']);
        $this->assertEquals($period['losses'], $summary['losses']);
        $this->get('/admin')->assertOk()->assertDontSee(__('admin.sample'));
        $this->get('/admin/farmers')->assertOk()->assertDontSee(__('admin.sample'));
        $this->get('/admin/assistance')->assertOk()->assertDontSee(__('admin.sample'));
        foreach (['/admin/materials', '/admin/monitoring', '/admin/reports'] as $page) {
            $this->get($page)->assertOk()->assertDontSee(__('admin.sample'));
        }

        Storage::disk('local')->assertExists('samples/evidence.png');
        $this->artisan('palai:remove-samples')->expectsConfirmation('Permanently remove these sample records from '.DB::getDatabaseName().'?', 'no')->assertExitCode(0);
        $this->assertSame($after, $this->counts());

        // A real applicant on a sample program stops the removal.
        $sample = AssistanceProgram::whereName('Rice seed assistance')->sole();
        $blocker = AssistanceApplication::factory()->create(['assistance_program_id' => $sample->id]);
        $this->artisan('palai:remove-samples')->expectsConfirmation('Permanently remove these sample records from '.DB::getDatabaseName().'?', 'yes')->assertExitCode(1);
        $this->assertSame($after['farms'], DB::table('farms')->count());
        $blocker->delete();
        $blocker->user->delete();

        $this->artisan('palai:remove-samples')->expectsConfirmation('Permanently remove these sample records from '.DB::getDatabaseName().'?', 'yes')->assertExitCode(0);
        $this->assertSame($before, $this->counts());
        $this->assertModelExists($real);
        $this->assertFalse(SampleData::present());
        Storage::disk('local')->assertMissing('samples/evidence.png');
        $this->artisan('palai:remove-samples')->expectsOutput('There is no sample data.')->assertExitCode(0);
    }
}
