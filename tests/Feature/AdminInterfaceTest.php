<?php

namespace Tests\Feature;

use App\Models\AssistanceApplication;
use App\Models\AssistanceProgram;
use App\Models\Association;
use App\Models\AssociationMember;
use App\Models\AuditLog;
use App\Models\CropSeason;
use App\Models\Farm;
use App\Models\FarmPlot;
use App\Models\IncomeLossReport;
use App\Models\InfoMaterial;
use App\Models\Role;
use App\Models\Subscription;
use App\Models\User;
use App\Services\AuditPresenter;
use App\Services\Display;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\MessageBag;
use Illuminate\Support\Str;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class AdminInterfaceTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = $this->account('admin');
        $this->actingAs($this->admin);
    }

    private function account(string $role): User
    {
        return User::factory()->create(['role_id' => Role::whereName($role)->sole()->id]);
    }

    private function notify(User $user, string $message): string
    {
        $id = (string) Str::uuid();
        $user->notifications()->create(['id' => $id, 'type' => 'test', 'data' => ['message' => $message]]);

        return $id;
    }

    /** Visible text only, without tags, scripts and attributes. */
    private function text(string $html): string
    {
        return html_entity_decode(strip_tags(preg_replace('/<(script|style)\b.*?<\/\1>/s', '', $html)));
    }

    public function test_button_and_table_contracts(): void
    {
        $button = Blade::render('<x-admin.button variant="danger" name="decision" value="rejected" aria-label="Reject case" :data-confirm="$text">Reject</x-admin.button>', ['text' => 'Are "you" sure?']);
        foreach (['<button', 'type="submit"', 'name="decision"', 'value="rejected"', 'aria-label="Reject case"', 'data-confirm="Are &quot;you&quot; sure?"', 'glass--danger'] as $part) {
            $this->assertStringContainsString($part, $button);
        }
        $link = Blade::render('<x-admin.button href="/x" variant="primary" icon="plus">New</x-admin.button>');
        $this->assertStringContainsString('<a href="/x"', $link);
        $this->assertStringNotContainsString('<button', $link);
        $this->assertStringContainsString('type="button"', Blade::render('<x-admin.button type="button">Print</x-admin.button>'));

        $table = Blade::render('@php($c = ["Name", ["label" => "Farms", "numeric" => true]])<x-admin.table stacked caption="T" :columns="$c"><tr><x-admin.cell header :column="$c[0]">A</x-admin.cell><x-admin.cell :column="$c[1]">2</x-admin.cell></tr></x-admin.table>');
        $this->assertMatchesRegularExpression('/<th scope="col"[^>]*class="number"[^>]*>Farms/', $table);
        $this->assertMatchesRegularExpression('/<td [^>]*class="number"[^>]*data-label="Farms"|<td [^>]*data-label="Farms"[^>]*class="number"/', $table);
        $this->assertStringContainsString('role="rowheader"', $table);
    }

    public function test_money_keeps_every_centavo(): void
    {
        foreach ([0 => '₱0.00', 5 => '₱0.05', 123456789 => '₱1,234,567.89', 999999999999999 => '₱9,999,999,999,999.99'] as $value => $text) {
            $this->assertSame($text, Display::peso($value));
        }
        $this->assertSame('—', Display::peso(null));
    }

    public function test_pages_in_each_language_have_one_heading_and_no_raw_keys(): void
    {
        $association = Association::factory()->create();
        $farmer = $this->account('farmer');
        AssociationMember::factory()->create(['user_id' => $farmer->id, 'association_id' => $association->id, 'status' => 'active']);
        Subscription::factory()->create(['association_id' => $association->id, 'status' => 'pending']);
        $program = AssistanceProgram::factory()->create();
        $pages = ['/admin', '/notifications', '/admin/associations/create', '/admin/assistance/create', '/admin/materials/create', '/admin/audit', '/admin/subscriptions', '/admin/monitoring',
            "/admin/farmers/$farmer->id", "/admin/associations/$association->id", "/admin/associations/$association->id/edit", "/admin/assistance/$program->id/edit", '/admin/farmers', '/admin/associations', '/admin/assistance', '/admin/materials'];
        foreach (['submitted', 'under_review', 'approved', 'rejected', 'withdrawn'] as $status) {
            $pages[] = '/admin/applications/'.AssistanceApplication::factory()->create(['status' => $status, 'submitted_at' => now()])->id;
            $pages[] = '/admin/applications?status='.$status;
        }
        foreach (['submitted', 'under_review', 'verified', 'returned', 'rejected'] as $status) {
            $pages[] = '/admin/income-loss/'.IncomeLossReport::factory()->create(['status' => $status])->id;
            $pages[] = '/admin/income-loss?status='.$status;
        }
        foreach (['draft', 'published', 'archived'] as $status) {
            $pages[] = '/admin/materials/'.InfoMaterial::factory()->create(['status' => $status])->id.'/edit';
        }
        foreach (['production', 'assistance', 'losses', 'membership'] as $type) {
            $pages[] = '/admin/reports?type='.$type;
        }
        foreach (['en', 'fil', 'ceb'] as $locale) {
            $this->admin->update(['locale' => $locale]);
            foreach ($pages as $page) {
                $html = $this->get($page)->assertOk()->assertSee('lang="'.$locale.'"', false)->getContent();
                $this->assertSame(1, substr_count($html, '<h1'), $page);
                $this->assertDoesNotMatchRegularExpression('/\b(admin|audit|common|assistance|farming|billing|auth)\.[a-z_]+/', $this->text($html), "$locale $page");
            }
        }
    }

    public function test_notifications_use_the_layout_for_each_role(): void
    {
        $officer = $this->account('association');
        AssociationMember::factory()->create(['user_id' => $officer->id, 'position' => 'officer', 'status' => 'active']);
        $farmer = $this->account('farmer');
        $this->get('/notifications')->assertOk()->assertSee(__('admin.no_notifications'));
        $mine = $this->notify($this->admin, 'For <b>admin</b>');
        $theirs = $this->notify($farmer, 'For farmer');
        $this->get('/notifications')->assertOk()->assertViewIs('admin.notifications.index')->assertSee('For <b>admin</b>')->assertDontSee('For farmer')->assertSee(__('admin.mark_read'));
        $this->post(route('notifications.read', $theirs))->assertNotFound();
        $this->post(route('notifications.read', $mine))->assertRedirect();
        $this->get('/notifications')->assertDontSee(__('admin.mark_read'))->assertSee(__('admin.already_read'));
        foreach ([$farmer, $officer] as $user) {
            $this->actingAs($user)->get('/notifications')->assertOk()->assertViewIs('notifications')->assertDontSee('id="sidebar"', false);
        }
        $this->assertNull($farmer->notifications()->sole()->read_at);
    }

    public function test_audit_text_names_people_and_hides_raw_context(): void
    {
        $log = fn (array $data) => AuditLog::create($data + ['subject_type' => 'User', 'subject_id' => 999999, 'actor_id' => $this->admin->id, 'context' => []]);
        $association = Association::factory()->create();
        $draft = AssistanceApplication::factory()->create(['status' => 'draft']);
        $log(['action' => 'AssociationUpdated', 'subject_type' => 'Association', 'subject_id' => $association->id, 'context' => ['fields' => ['name', 'contact']]]);
        $log(['action' => 'ApplicationReviewed', 'subject_type' => 'AssistanceApplication', 'subject_id' => $draft->id, 'context' => ['state' => 'approved']]);
        $log(['action' => 'ReportExported', 'subject_type' => 'Report', 'context' => ['type' => 'losses', 'filters' => ['from' => '2026-01-01', 'to' => '2026-02-01', 'province' => '<i>Cebu</i>', 'municipality' => null]]]);
        $log(['action' => 'FarmerUpdated', 'actor_id' => null]);
        $log(['action' => '<script>odd', 'subject_type' => 'Weird.type', 'context' => ['secret' => 'hidden value', 'fields' => ['password']]]);
        $html = $this->get('/admin/audit')->assertOk()
            ->assertSee($this->admin->name)->assertSee(__('audit.actions.AssociationUpdated'))->assertSee('Changed: name, contact')
            ->assertSee(route('admin.associations.show', $association))->assertDontSee(route('admin.applications.show', $draft))
            ->assertSee('New status: Approved')->assertSee('Period: 2026-01-01 to 2026-02-01')->assertSee('<i>Cebu</i>')
            ->assertSee(__('audit.system'))->assertSee(__('audit.other_action'))->assertSee(__('audit.more'))
            ->assertDontSee('hidden value')->assertDontSee('<script>odd', false)->getContent();
        foreach (['"fields"', '{"', 'password', 'Weird.type'] as $raw) {
            $this->assertStringNotContainsString($raw, $this->text($html));
        }
    }

    public function test_audit_separates_a_missing_user_from_the_system(): void
    {
        $item = new AuditLog(['action' => 'FarmerUpdated', 'subject_type' => 'User', 'subject_id' => 999999, 'actor_id' => 888888, 'context' => []]);
        $item->created_at = now();
        $row = app(AuditPresenter::class)->rows([$item])[0];
        $this->assertSame('Removed user #888888', $row['actor']);
        $this->assertNull($row['url']);
    }

    public function test_audit_filters_include_both_dates_and_keep_text_search(): void
    {
        foreach (['2026-03-01 00:00:00', '2026-03-02 23:59:59', '2026-03-03 00:00:00', '2026-02-28 23:59:59'] as $at) {
            $item = AuditLog::create(['action' => 'FarmerUpdated', 'subject_type' => 'User', 'subject_id' => 1, 'actor_id' => null, 'context' => []]);
            DB::table('audit_logs')->where('id', $item->id)->update(['created_at' => $at]);
        }
        $this->get('/admin/audit?from=2026-03-01&to=2026-03-02')->assertOk()->assertViewHas('items', fn ($rows) => $rows->total() === 2);
        $this->get('/admin/audit?action=Farmer')->assertViewHas('items', fn ($rows) => $rows->total() === 4);
        $this->get('/admin/audit?action=Program')->assertViewHas('items', fn ($rows) => $rows->total() === 0);
        foreach (['from=bad', 'from=2026-03-02&to=2026-03-01', 'action[]=x'] as $query) {
            $this->get('/admin/audit?'.$query)->assertRedirect('/admin/audit')->assertSessionHasErrors();
        }
    }

    public function test_audit_queries_do_not_grow_with_rows(): void
    {
        $count = function () {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->get('/admin/audit')->assertOk();

            return count(DB::getQueryLog());
        };
        $add = function () {
            AuditLog::create(['action' => 'AssociationUpdated', 'subject_type' => 'Association', 'subject_id' => Association::factory()->create()->id, 'actor_id' => User::factory()->create()->id, 'context' => []]);
            AuditLog::create(['action' => 'ProgramUpdated', 'subject_type' => 'AssistanceProgram', 'subject_id' => AssistanceProgram::factory()->create()->id, 'actor_id' => $this->admin->id, 'context' => []]);
        };
        $add();
        $count(); // The first request also loads the signed-in user's role.
        $one = $count();
        for ($i = 0; $i < 14; $i++) {
            $add();
        }
        $this->assertSame($one, $count());
    }

    public function test_decision_and_membership_buttons_keep_their_payloads(): void
    {
        $application = AssistanceApplication::factory()->create(['status' => 'under_review', 'submitted_at' => now()]);
        $html = $this->get("/admin/applications/$application->id")->assertSee(__('admin.approve'))->getContent();
        foreach (['approved', 'rejected'] as $value) {
            $this->assertMatchesRegularExpression('/<button[^>]*name="decision"[^>]*value="'.$value.'"/', $html);
        }
        $loss = IncomeLossReport::factory()->create(['status' => 'under_review', 'claimed_centavos' => 125050]);
        $url = "/admin/income-loss/$loss->id";
        $html = $this->get($url)->assertSee('data-claim-centavos="125050"', false)->getContent();
        foreach (['verified', 'returned', 'rejected'] as $value) {
            $this->assertMatchesRegularExpression('/<button[^>]*name="decision"[^>]*value="'.$value.'"/', $html);
        }
        $this->from($url)->post("$url/decide", ['decision' => 'verified', 'verified_pesos' => '1250.51', 'review_note' => 'Checked'])->assertSessionHasErrors();
        $this->assertSame('under_review', $loss->fresh()->status->value);
        $this->get($url)->assertSee('id="errors"', false)->assertSee('1250.51');

        $member = AssociationMember::factory()->create(['user_id' => $this->account('farmer')->id, 'status' => 'pending']);
        $html = $this->get("/admin/farmers/$member->user_id")->getContent();
        foreach (['active', 'rejected'] as $value) {
            $this->assertMatchesRegularExpression('/<button[^>]*name="status"[^>]*value="'.$value.'"/', $html);
        }
    }

    public function test_error_summary_links_only_to_fields_on_the_page(): void
    {
        $this->from('/admin/associations/create')->post('/admin/associations', ['name' => ''])->assertSessionHasErrors('name');
        $this->get('/admin/associations/create')->assertSee('href="#f-name"', false)->assertSee('id="f-name"', false)->assertSee('aria-describedby="f-name-error"', false);
        $this->withSession(['errors' => (new ViewErrorBag)->put('default', new MessageBag(['status' => 'Already decided']))])
            ->get('/admin')->assertSee('Already decided')->assertDontSee('href="#f-status"', false);
    }

    public function test_profile_totals_are_not_limited_lists(): void
    {
        $farmer = $this->account('farmer');
        $farm = Farm::factory()->create(['user_id' => $farmer->id]);
        for ($i = 0; $i < 11; $i++) {
            $plot = FarmPlot::factory()->create(['farm_id' => $farm->id]);
            CropSeason::factory()->create(['farm_plot_id' => $plot->id, 'status' => 'active']);
            AssistanceApplication::factory()->create(['user_id' => $farmer->id, 'status' => 'submitted', 'submitted_at' => now()]);
        }
        AssistanceApplication::factory()->create(['user_id' => $farmer->id, 'status' => 'approved']);
        IncomeLossReport::factory()->create(['user_id' => $farmer->id, 'crop_season_id' => CropSeason::firstOrFail()->id, 'status' => 'under_review']);
        $this->get("/admin/farmers/$farmer->id")->assertOk()->assertViewHas('activeSeasons', 11)->assertViewHas('openCases', 12)->assertSee(__('admin.latest_ten'));
    }

    public function test_program_page_counts_withdrawn_applications(): void
    {
        $program = AssistanceProgram::factory()->create();
        AssistanceApplication::factory()->count(2)->create(['assistance_program_id' => $program->id, 'status' => 'withdrawn']);
        AssistanceApplication::factory()->create(['status' => 'withdrawn']);
        $this->get("/admin/assistance/$program->id/edit")->assertSee(__('assistance.withdrawn').' (2)')->assertSee(e(route('admin.applications.index', ['program' => $program->id, 'status' => 'withdrawn'])), false);
        $this->get('/admin/assistance/create')->assertDontSee(__('assistance.withdrawn'));
    }

    public function test_lists_keep_filters_through_a_record_and_back(): void
    {
        $application = AssistanceApplication::factory()->create(['status' => 'submitted', 'submitted_at' => now()]);
        $url = "/admin/applications/$application->id";
        $back = e(route('admin.applications.index', ['status' => 'submitted', 'page' => 2]));
        $query = '?'.http_build_query(['return' => ['status' => 'submitted', 'page' => 2, 'evil' => 'https://example.test/']]);
        $this->get('/admin/applications?status=submitted')->assertSee(e(route('admin.applications.show', ['item' => $application, 'return' => ['status' => 'submitted']])), false);
        $this->get($url.$query)->assertOk()->assertSee($back, false)->assertDontSee('example.test/', false);
        $this->post("$url/start$query")->assertRedirect(route('admin.applications.show', ['item' => $application, 'return' => ['status' => 'submitted', 'page' => 2]]));
        foreach (['return=https://example.test', 'return[status]=decided', 'return[page]=-1', 'return[status][]=x'] as $bad) {
            $this->get("$url?$bad")->assertOk()->assertDontSee('example.test', false)->assertSee('href="'.route('admin.applications.index').'"', false);
        }
    }

    public function test_filter_chips_drop_linked_filters_and_page(): void
    {
        Association::factory()->create(['province' => 'Cebu', 'municipality' => 'Bogo']);
        $html = $this->get('/admin/monitoring?province=Cebu&municipality=Bogo&farm_status=draft&from=2026-01-01&to=2026-02-01')->assertOk()->getContent();
        preg_match_all('/<a class="chip" href="([^"]+)"><span class="sr-only">/', $html, $found);
        $links = array_map('html_entity_decode', $found[1]);
        $this->assertCount(4, $links);
        $this->assertStringNotContainsString('municipality', $links[0]);
        $this->assertStringContainsString('province=Cebu', $links[1]);
        $this->assertStringNotContainsString('from=', $links[3]);
        $this->assertStringNotContainsString('to=', $links[3]);
        $this->get('/admin/monitoring')->assertDontSee(__('admin.remove_filter'));
    }

    public function test_shell_counts_follow_a_decision(): void
    {
        $item = AssistanceApplication::factory()->create(['status' => 'under_review', 'submitted_at' => now()]);
        $this->assertSame(2, substr_count($this->get('/admin/applications')->getContent(), 'class="count"'));
        $this->post("/admin/applications/$item->id/decide", ['decision' => 'rejected', 'review_note' => 'No']);
        $this->assertSame(0, substr_count($this->get('/admin/applications')->getContent(), 'class="count"'));
    }

    public function test_large_counts_stay_exact_for_screen_readers(): void
    {
        $render = fn (int $value) => trim(Blade::render('<x-admin.count :value="$value">open</x-admin.count>', compact('value')));
        $this->assertSame('', $render(0));
        $this->assertStringContainsString('<span class="count">11<', $render(11));
        $this->assertStringContainsString('<span class="count">99<', $render(99));
        $this->assertStringContainsString('<span aria-hidden="true">99+</span><span class="sr-only">1,280</span>', $render(1280));
    }

    public function test_assistance_tabs_are_on_lists_only_and_count_each_queue_once(): void
    {
        $item = AssistanceApplication::factory()->create(['status' => 'submitted', 'submitted_at' => now()]);
        foreach (['/admin/assistance', '/admin/applications', '/admin/income-loss'] as $url) {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->get($url)->assertOk()->assertSee('<nav class="tabs"', false);
            $counts = array_filter(array_column(DB::getQueryLog(), 'query'), fn ($sql) => str_contains($sql, 'status, count(*) as total'));
            DB::disableQueryLog();
            $this->assertCount(2, $counts, $url);
        }
        foreach (['/admin', '/admin/farmers', '/admin/assistance/create', "/admin/applications/$item->id"] as $url) {
            $this->get($url)->assertOk()->assertDontSee('<nav class="tabs"', false);
        }
    }

    public function test_program_timing_and_status_links(): void
    {
        $today = today();
        $timing = fn (int $opens, int $closes) => Display::programTiming($today->copy()->addDays($opens), $today->copy()->addDays($closes), $today);
        $this->assertSame('Closes in 5 days', $timing(0, 5));
        $this->assertSame('Closes today', $timing(-5, 0));
        $this->assertSame('Closes tomorrow', $timing(-5, 1));
        $this->assertSame('Closed yesterday', $timing(-5, -1));
        $this->assertSame('Closed 10 days ago', $timing(-20, -10));
        $this->assertSame('Opens tomorrow', $timing(1, 5));
        $this->assertSame('Opens in 10 days', $timing(10, 20));

        $program = AssistanceProgram::factory()->create(['name' => 'Seed & tools', 'opens_on' => $today, 'closes_on' => $today]);
        AssistanceApplication::factory()->create(['assistance_program_id' => $program->id, 'status' => 'submitted', 'submitted_at' => now()]);
        $this->get('/admin/assistance?q=Seed+%26&state=open')->assertOk()
            ->assertSee('Closes today')->assertSee('1 program')
            ->assertSee('href="'.e(route('admin.assistance.index', ['q' => 'Seed &', 'state' => 'upcoming'])).'"', false)
            ->assertSee('<input type="hidden" name="state" value="open">', false)
            ->assertSee('class="needs" href="'.e(route('admin.applications.index', ['program' => $program->id, 'status' => 'needs_action'])).'"', false);
    }

    public function test_future_months_are_not_reported_as_zero(): void
    {
        $html = Blade::render('<x-admin.bar-chart variant="columns" title="Harvest" empty="None" total="5 kg" :values="[\'Jan\'=>5,\'Feb\'=>0]" :pending="[\'Mar\']"/>');
        [$chart, $table] = explode('<details>', $html);
        $this->assertStringContainsString('class="pending"', $chart);
        $this->assertStringContainsString('5 kg', $chart);
        $this->assertStringContainsString('Feb', $table);
        $this->assertStringNotContainsString('Mar', $table);
    }

    public function test_clear_filters_appears_only_when_filtering(): void
    {
        User::factory()->create(['name' => 'Alma Reyes']);
        $this->get('/admin/farmers')->assertOk()->assertSee('1 farmer')->assertSee('>AR<', false)->assertDontSee(__('admin.clear'));
        $this->get('/admin/farmers?q=Alma')->assertOk()->assertSee(__('admin.clear'));
    }
}
