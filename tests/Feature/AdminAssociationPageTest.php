<?php

namespace Tests\Feature;

use App\Models\Association;
use App\Models\AssociationMember;
use App\Models\CropSeason;
use App\Models\Farm;
use App\Models\FarmPlot;
use App\Models\Harvest;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminAssociationPageTest extends TestCase
{
    use RefreshDatabase;

    private Association $item;

    private string $url;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-04-30 10:00:00');
        $this->actingAs(User::factory()->create(['role_id' => Role::whereName('admin')->sole()->id]));
        $this->item = Association::factory()->create();
        $this->url = "/admin/associations/{$this->item->id}";
    }

    private function member(string $status, ?Association $group = null): AssociationMember
    {
        $member = AssociationMember::factory()->create(['association_id' => ($group ?? $this->item)->id, 'status' => $status]);
        $farm = Farm::factory()->create(['user_id' => $member->user_id, 'area_ha' => 2, 'status' => 'verified']);
        $plot = FarmPlot::factory()->create(['farm_id' => $farm->id, 'area_ha' => 1]);
        $season = CropSeason::factory()->create(['farm_plot_id' => $plot->id, 'variety' => 'Jasmine', 'status' => 'active']);
        Harvest::factory()->create(['crop_season_id' => $season->id, 'quantity_kg' => 100, 'harvested_on' => today()]);

        return $member;
    }

    public function test_figures_cover_active_members_of_this_association_only(): void
    {
        $this->member('active');
        $this->member('active');
        $pending = $this->member('pending');
        $this->member('suspended');
        $this->member('active', Association::factory()->create());
        AssociationMember::factory()->create(['association_id' => $this->item->id, 'status' => 'active', 'position' => 'officer']);
        $page = $this->get($this->url)->assertOk()->assertSee('4.00 ha');
        $this->assertEquals(['verified' => 2], $page->viewData('current')['statuses']);
        $this->assertEquals(['Jasmine' => 2], $page->viewData('varieties'));
        $this->assertEquals(200, array_sum($page->viewData('harvest')));
        $this->assertCount(12, $page->viewData('harvest'));
        preg_match_all('/<strong class="">([^<]+)<\/strong>/', $page->getContent(), $cards);
        $this->assertSame(['2', '1', '1', '4.00 ha'], $cards[1]);
        foreach (['active' => 2, 'pending' => 1, 'officers' => 1, 'others' => 1] as $key => $count) {
            $this->assertSame($count, $page->viewData('groups')[$key]->total());
            $page->assertSee('id="'.$key.'"', false);
        }
        $page->assertSeeInOrder(['id="farming"', 'id="pending"', 'id="active"', 'id="others"', 'id="officers"'], false);
        $card = substr($page->getContent(), strpos($page->getContent(), 'class="association member"'));
        $this->assertStringContainsString('href="'.route('admin.farmers.show', $pending->user_id).'"', substr($card, 0, strpos($card, '</article>')));
    }

    public function test_an_empty_association_opens(): void
    {
        $this->get($this->url)->assertOk()->assertSee(__('admin.no_active'))->assertSee(__('admin.no_pending'))->assertSee(__('admin.no_officers'))
            ->assertSee(__('admin.no_harvest'))->assertSee(__('admin.no_farms'))->assertDontSee('id="others"', false);
    }

    public function test_queries_do_not_grow_with_members_and_pages_keep_their_section(): void
    {
        $count = function () {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->get($this->url)->assertOk();

            return count(DB::getQueryLog());
        };
        $this->member('active');
        $this->member('pending');
        $count(); // The first request also loads the administrator's role.
        $before = $count();
        for ($i = 0; $i < 16; $i++) {
            $this->member('active');
        }
        $this->member('pending');
        $this->assertSame($before, $count());
        $this->get($this->url)->assertSee('active=2#active', false);
    }
}
