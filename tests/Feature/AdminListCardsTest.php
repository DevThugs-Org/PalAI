<?php

namespace Tests\Feature;

use App\Models\AssistanceApplication;
use App\Models\AssistanceProgram;
use App\Models\IncomeLossReport;
use App\Models\InfoMaterial;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminListCardsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create(['role_id' => Role::firstOrCreate(['name' => 'admin'])->id]));
    }

    /** Follows every status card and checks that its number is the total of the list it opens. */
    private function assertCardsMatch(string $url, string $list, array $expected): void
    {
        $html = $this->get($url)->assertOk()->getContent();
        preg_match('/<nav class="stat-links.*?<\/nav>/s', $html, $nav);
        preg_match_all('/<a href="([^"]+)".*?<strong>([\d,]+)<\/strong>/s', $nav[0], $cards, PREG_SET_ORDER);
        $this->assertSame($expected, array_map(fn ($card) => (int) $card[2], $cards), $url);
        $this->assertSame(1, substr_count($nav[0], 'aria-current="true"'));
        foreach ($cards as [, $href, $count]) {
            $this->get(html_entity_decode($href))->assertOk()->assertViewHas($list, fn ($rows) => $rows->total() === (int) $count);
        }
    }

    public function test_program_cards_match_their_lists(): void
    {
        $dates = fn (int $from, int $to) => ['opens_on' => today()->addDays($from), 'closes_on' => today()->addDays($to)];
        AssistanceProgram::factory()->create(['name' => 'Seed today'] + $dates(0, 0));
        AssistanceProgram::factory()->create(['name' => 'Seed open'] + $dates(-5, 5));
        AssistanceProgram::factory()->create(['name' => 'Pump later'] + $dates(1, 5));
        AssistanceProgram::factory()->create(['name' => 'Seed past'] + $dates(-9, -1));
        $this->assertCardsMatch('/admin/assistance', 'programs', [4, 2, 1, 1]);
        $this->assertCardsMatch('/admin/assistance?q=Seed&state=closed', 'programs', [3, 2, 0, 1]);
    }

    public function test_queue_cards_match_their_lists_with_one_count_query(): void
    {
        $program = AssistanceProgram::factory()->create();
        foreach (['submitted', 'submitted', 'under_review', 'approved', 'rejected', 'withdrawn'] as $i => $status) {
            AssistanceApplication::factory()->create(['status' => $status, 'submitted_at' => now()] + ($i ? [] : ['assistance_program_id' => $program->id]));
        }
        AssistanceApplication::factory()->create(['status' => 'draft']);
        foreach (['submitted', 'verified', 'returned', 'rejected'] as $i => $status) {
            IncomeLossReport::factory()->create(['status' => $status, 'cause' => $i ? 'Flood' : 'Storm']);
        }
        $this->assertCardsMatch('/admin/applications', 'items', [3, 2, 1, 1, 1, 1]);
        $this->assertCardsMatch("/admin/applications?program=$program->id&status=approved", 'items', [1, 1, 0, 0, 0, 0]);
        $this->assertCardsMatch('/admin/income-loss', 'items', [1, 1, 0, 1, 1, 1]);
        $this->assertCardsMatch('/admin/income-loss?cause=Flood', 'items', [0, 0, 0, 1, 1, 1]);
        foreach (['/admin/applications', '/admin/income-loss'] as $url) {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->get($url)->assertOk();
            $this->assertCount(1, array_filter(array_column(DB::getQueryLog(), 'query'), fn ($sql) => str_contains($sql, 'count(*) as amount')));
            DB::disableQueryLog();
        }
    }

    public function test_material_cards_match_their_lists_and_offer_only_real_files(): void
    {
        InfoMaterial::factory()->create(['title' => 'With file', 'status' => 'published', 'locale' => 'en', 'file_path' => 'materials/a.pdf']);
        InfoMaterial::factory()->create(['title' => 'No file', 'status' => 'draft', 'locale' => 'fil', 'file_path' => null]);
        InfoMaterial::factory()->create(['status' => 'archived', 'locale' => 'fil', 'file_path' => null]);
        $this->assertCardsMatch('/admin/materials', 'materials', [3, 1, 1, 1]);
        $this->assertCardsMatch('/admin/materials?locale=fil&status=draft', 'materials', [2, 1, 0, 1]);
        $this->get('/admin/materials?status=published')->assertSee(__('admin.download_pdf').' · With file');
        $this->get('/admin/materials?status=draft')->assertDontSee(__('admin.download_pdf'))->assertSee(__('admin.no_pdf'));
    }

    public function test_program_card_shows_review_and_time_only_when_they_apply(): void
    {
        $program = AssistanceProgram::factory()->create(['opens_on' => today()->subDay(), 'closes_on' => today()->addDays(2)]);
        $review = e(__('admin.review_case').' 1 · '.$program->name);
        $this->get('/admin/assistance')->assertSee('style="width:50%"', false)->assertDontSee($review, false);
        AssistanceApplication::factory()->create(['assistance_program_id' => $program->id, 'status' => 'submitted', 'submitted_at' => now()]);
        $this->get('/admin/assistance')->assertSee($review, false);
        $program->update(['opens_on' => today()->addDay()]);
        $this->get('/admin/assistance')->assertDontSee('time-bar', false);
        $program->update(['opens_on' => today()->subDays(9), 'closes_on' => today()->subDay()]);
        $this->get('/admin/assistance')->assertDontSee('time-bar', false);
    }
}
