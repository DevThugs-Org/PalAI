<?php

namespace Tests\Feature;

use App\Models\Association;
use App\Models\AssociationMember;
use App\Models\Farm;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\TandagAssociationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminMapTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.mapbox.token' => 'pk.test']);
        $this->actingAs(User::factory()->create(['role_id' => Role::whereName('admin')->sole()->id]));
    }

    private function points(string $html): array
    {
        preg_match('/<script type="application\/json" id="map-data">(.*?)<\/script>/s', $html, $found);

        return json_decode($found[1], true, flags: JSON_THROW_ON_ERROR)['points'];
    }

    public function test_tandag_seeder_adds_21_once_and_keeps_edits(): void
    {
        $this->seed(TandagAssociationSeeder::class);
        $this->assertSame(21, Association::where('municipality', 'Tandag City')->where('province', 'Surigao del Sur')->whereNotNull(['contact', 'latitude', 'longitude'])->count());
        $this->assertSame(3, Association::whereNull('address')->count());
        $item = Association::whereName('Mabua Farmers Association')->sole();
        $item->update(['contact' => 'New chairperson']);
        $this->seed(TandagAssociationSeeder::class);
        $this->assertSame(21, Association::count());
        $this->assertSame('New chairperson', $item->fresh()->contact);

        $page = $this->get('/admin/associations')->assertOk()->assertSee('21 associations')->assertSee('Brgy. Mabua, Tandag City, Surigao del Sur')
            ->assertSee(__('admin.map.no_barangay'))->assertSee(__('admin.map.approximate'));
        $this->assertSame(21, substr_count($page->getContent(), '<article class="association">'));
        $this->assertCount(21, $this->points($page->getContent()));
        $this->get('/admin/associations?q=Rosario')->assertViewHas('items', fn ($items) => $items->total() === 2);
    }

    public function test_map_counts_match_active_members_and_hide_farm_positions(): void
    {
        $item = Association::factory()->create(['name' => '</script><b>Rice', 'latitude' => 9.05, 'longitude' => 126.2]);
        $farmer = User::factory()->create(['name' => 'Alma Reyes']);
        Farm::factory()->create(['user_id' => $farmer->id, 'latitude' => 10.9876543, 'longitude' => 123.5678912]);
        AssociationMember::factory()->create(['association_id' => $item->id, 'user_id' => $farmer->id, 'status' => 'active']);
        AssociationMember::factory()->create(['association_id' => $item->id, 'status' => 'pending']);
        AssociationMember::factory()->create(['association_id' => $item->id, 'status' => 'active', 'position' => 'officer']);
        foreach (['/admin/farmers?status=active', '/admin/associations', "/admin/associations/$item->id"] as $url) {
            $html = $this->get($url)->assertOk()->assertDontSee('10.9876543')->assertDontSee('123.5678912')->assertDontSee('</script><b>Rice', false)->getContent();
            $points = $this->points($html);
            $this->assertCount(1, $points);
            $this->assertSame(1, $points[0]['members'], $url);
            $this->assertStringNotContainsString('Alma', json_encode($points));
        }
        $this->assertSame(route('admin.farmers.index', ['association' => $item->id, 'status' => 'active']), $this->points($this->get('/admin/farmers?status=active')->getContent())[0]['url']);
    }

    public function test_pages_work_without_a_usable_token(): void
    {
        $item = Association::factory()->create(['address' => 'Brgy. Mabua', 'latitude' => 9.05, 'longitude' => 126.2]);
        foreach ([null, '', 'sk.secret'] as $token) {
            config(['services.mapbox.token' => $token]);
            foreach (['/admin/associations', '/admin/farmers', "/admin/associations/$item->id", "/admin/associations/$item->id/edit", '/admin/associations/create'] as $url) {
                $this->get($url)->assertOk()->assertDontSee('api.mapbox.com')->assertDontSee('id="map-data"', false)->assertDontSee('sk.secret')->assertDontSee('data-map-open', false);
            }
            $this->get('/admin/associations')->assertSee('Brgy. Mabua');
        }
    }

    public function test_location_rules_and_confirmation(): void
    {
        $item = Association::factory()->create(['latitude' => 9.05, 'longitude' => 126.2]);
        $url = "/admin/associations/$item->id";
        $data = $item->only(['name', 'municipality', 'province']);
        foreach ([['latitude' => 91, 'longitude' => 1], ['latitude' => 1, 'longitude' => 181], ['latitude' => 1, 'longitude' => ''], ['latitude' => '', 'longitude' => 1], ['latitude' => 'x', 'longitude' => 1], ['latitude' => '1.12345678', 'longitude' => 1]] as $bad) {
            $this->put($url, $data + $bad)->assertSessionHasErrors();
        }
        $this->put($url, $data + ['address' => 'Brgy. Mabua', 'latitude' => '9.0500000', 'longitude' => '126.2000000'])->assertSessionHasNoErrors();
        $this->assertFalse($item->fresh()->location_confirmed);
        $this->put($url, $data + ['latitude' => '9.0612345', 'longitude' => '126.2'])->assertSessionHasNoErrors();
        $this->assertTrue($item->fresh()->location_confirmed);
        $this->get($url)->assertOk()->assertDontSee(__('admin.map.approximate'))->assertDontSee(__('admin.map.no_barangay'));
        $this->get('/admin/audit')->assertOk()->assertSee(__('audit.fields.latitude'));
        $this->put($url, $data + ['latitude' => '', 'longitude' => ''])->assertSessionHasNoErrors();
        $this->assertFalse($item->fresh()->location_confirmed);
        $this->get($url)->assertOk()->assertSee(__('admin.map.none'));
        $this->get('/admin/associations')->assertOk()->assertDontSee('data-layout="map"', false);
    }
}
