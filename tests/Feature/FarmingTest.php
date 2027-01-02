<?php

namespace Tests\Feature;

use App\Models\Association;
use App\Models\CropSeason;
use App\Models\Farm;
use App\Models\FarmActivity;
use App\Models\Role;
use App\Models\User;
use App\Services\GeoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FarmingTest extends TestCase
{
    use RefreshDatabase;

    public function test_season_records(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post('/farmer/farms', ['name' => 'Rice', 'latitude' => 10, 'longitude' => 120, 'area_ha' => '1.1'])->assertRedirect()->assertSessionHasNoErrors();
        $farm = Farm::firstOrFail();
        $this->post("/farmer/farms/$farm->id/plots", ['name' => 'North', 'area_ha' => '1.1'])->assertRedirect()->assertSessionHasNoErrors();
        $this->post("/farmer/farms/$farm->id/plots", ['name' => 'South', 'area_ha' => '0.01'])->assertStatus(422);
        $plot = $farm->plots->sole();
        foreach (['A', 'B'] as $variety) {
            $this->post("/farmer/plots/$plot->id/seasons", compact('variety') + ['planted_on' => today()->subMonth()->toDateString()])->assertRedirect()->assertSessionHasNoErrors();
        }
        [$a,$b] = $plot->seasons;
        $this->patch("/farmer/seasons/$a->id", ['status' => 'active'])->assertRedirect()->assertSessionHasNoErrors();
        $this->patch("/farmer/seasons/$b->id", ['status' => 'active'])->assertStatus(422);
        $base = "/farmer/seasons/$a->id/";
        $this->post($base.'activities', ['type' => 'planting', 'growth_stage' => 'Seedling', 'performed_at' => now()->toDateTimeString(), 'notes' => 'Planted', 'input' => ['category' => 'seed', 'name' => 'Rice', 'quantity' => '1', 'unit' => 'kg']])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseCount('input_records', 1);
        $this->post($base.'expenses', ['category' => 'labor', 'amount' => '20.01', 'spent_on' => today()->toDateString()])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('expenses', ['amount_centavos' => 2001]);
        $harvest = ['quantity_kg' => 2, 'price_per_kg' => '12.30'];
        $this->post($base.'harvests', $harvest + ['harvested_on' => '2000-01-01'])->assertStatus(422);
        $this->post($base.'harvests', $harvest + ['harvested_on' => today()->toDateString()])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('harvests', ['price_per_kg_centavos' => 1230]);
        $this->withoutVite();
        foreach (['farms', 'activities', 'activities/import', 'expenses', 'harvests'] as $path) {
            $this->get('/farmer/'.$path)->assertOk();
        }
        $this->patch("/farmer/seasons/$a->id", ['status' => 'harvested', 'ended_on' => today()->toDateString()])->assertRedirect()->assertSessionHasNoErrors();
    }

    public function test_import_is_atomic_and_repeatable(): void
    {
        $s = CropSeason::factory()->create();
        $this->actingAs($s->farmPlot->farm->user);
        $url = '/farmer/activities/import';
        $note = ['field' => 'West', 'stage' => 'Heading', 'note' => 'Green', 'time' => 1700000000123, 'season_id' => $s->id];
        $this->postJson($url, ['entries' => [[]]])->assertUnprocessable();
        $this->postJson($url, ['entries' => [$note, ['season_id' => CropSeason::factory()->create()->id] + $note]])->assertForbidden();
        $this->assertDatabaseCount('farm_activities', 0);
        foreach ([1, 0] as $saved) {
            $this->postJson($url, ['entries' => [$note]])->assertOk()->assertJson(compact('saved'));
        }
        $a = FarmActivity::sole();
        $this->assertSame('Green', $a->notes);
        $this->assertSame('Heading', $a->growth_stage->value);
        $this->assertSame(1700000000123, $a->performed_at->getTimestampMs());
        $this->postJson($url, ['entries' => [['time' => 1700000000999] + $note, ['note' => 'Conflict'] + $note]])->assertStatus(409);
        $this->assertDatabaseCount('farm_activities', 1);
    }

    public function test_officer_loses_access_after_membership_ends(): void
    {
        $f = Farm::factory()->create();
        $o = User::factory()->create(['role_id' => Role::whereName('association')->firstOrFail()->id]);
        $a = Association::create(['name' => 'A', 'province' => 'P', 'municipality' => 'M']);
        foreach ([[$o, 'officer'], [$f->user, 'member']] as [$user,$position]) {
            $m = $a->members()->create(['user_id' => $user->id, 'position' => $position]);
            $m->forceFill(['status' => 'active'])->save();
        }
        $f->submit();
        $this->actingAs($o)->post("/association/farms/$f->id/review", ['status' => 'verified'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('verified', $f->refresh()->status->value);
        $this->withoutVite();
        $this->get('/association/records')->assertOk();
        $f->revise(['area_ha' => '3']);
        $this->assertSame('draft', $f->status->value);
        $m->forceFill(['status' => 'left'])->save();
        $this->assertFalse($o->can('view', $f));
    }

    public function test_plots_cannot_change_during_review(): void
    {
        $this->withoutVite();
        $farm = Farm::factory()->create();
        $url = "/farmer/farms/$farm->id/plots";
        $farm->submit();
        $this->actingAs($farm->user)->post($url, ['name' => 'Late', 'area_ha' => '0.01'])->assertStatus(422);
        $this->assertDatabaseCount('farm_plots', 0);
        $this->get('/farmer/farms')->assertOk()->assertDontSee($url);
    }

    public function test_polygon_area_and_containment(): void
    {
        $outer = ['type' => 'Polygon', 'coordinates' => [[[0, 0], [0.001, 0], [0.001, 0.001], [0, 0.001], [0, 0]]]];
        $geo = new GeoService;
        $this->assertEqualsWithDelta(1.236, $geo->area($outer), 0.002);
        $this->assertTrue($geo->contains($outer, $outer));
    }
}
