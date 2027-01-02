<?php

namespace Tests\Feature;

use App\Models\AssociationMember;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_locales_navigation_and_metadata(): void
    {
        $this->withoutVite();
        foreach (['en', 'ceb', 'fil'] as $locale) {
            $html = $this->withSession(['locale' => $locale])->get('/')
                ->assertOk()->assertSee(__('home.title'))->assertSee(route('login'))
                ->assertSee(route('register'))->getContent();
            $this->assertSame(1, substr_count($html, '<h1>'));
            $this->assertStringNotContainsString('Illustrative imagery · Demo data', $html);
            foreach (['farmer', 'screening', 'harvest'] as $scene) {
                $this->assertStringContainsString("/images/home/{$scene}-1250.avif", $html);
                foreach ([540, 1250] as $width) {
                    foreach (['avif', 'webp'] as $type) {
                        $this->assertFileExists(public_path("images/home/{$scene}-{$width}.{$type}"));
                    }
                }
            }
            preg_match_all('/ id="([^"]+)"/', $html, $ids);
            $this->assertSame($ids[1], array_unique($ids[1]));
            preg_match_all('/href="#([^"]+)"/', $html, $links);
            $this->assertEmpty(array_diff($links[1], $ids[1]));
            preg_match('~application/ld\+json">(.*?)</script>~s', $html, $json);
            $this->assertSame('WebSite', json_decode($json[1], true)['@type']);
        }
    }

    public function test_signed_in_visitors_get_their_workspace(): void
    {
        $this->withoutVite();
        foreach (['admin', 'association', 'farmer'] as $name) {
            $user = User::factory()->create(['role_id' => Role::whereName($name)->sole()->id]);
            if ($name === 'association') {
                AssociationMember::factory()->create(['user_id' => $user->id, 'position' => 'officer', 'status' => 'active']);
            }
            $this->actingAs($user)->get('/')->assertOk()
                ->assertSee(route($name.'.dashboard'))->assertDontSee(route('register'));
        }
    }
}
