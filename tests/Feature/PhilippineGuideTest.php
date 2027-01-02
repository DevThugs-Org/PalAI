<?php

namespace Tests\Feature;

use App\Models\InfoMaterial;
use App\Models\Role;
use App\Models\User;
use App\Services\SampleData;
use Database\Seeders\PhilippineGuideSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class PhilippineGuideTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Http::preventStrayRequests();
        $this->admin = User::factory()->create(['role_id' => Role::whereName('admin')->sole()->id]);
    }

    /** Serves small test files whose hashes stand in for the real ones. */
    private function guideSeeder(array $files): PhilippineGuideSeeder
    {
        $seeder = new class extends PhilippineGuideSeeder
        {
            public static array $list = [];

            public static function guides(): array
            {
                return self::$list;
            }
        };
        $fakes = [];
        $seeder::$list = [];
        foreach ($files as $i => [$served, $checked]) {
            $url = "https://guides.test/$i.pdf";
            $fakes[$url] = Http::response($served);
            $seeder::$list[] = ["Guide $i", 'Planting', 'ceb', 'DA', 2017, $url, hash('sha256', $checked), 'Summary'];
        }
        Http::fake($fakes);

        return $seeder;
    }

    public function test_guides_are_published_once_and_only_samples_are_archived(): void
    {
        $reviewer = User::factory()->create(['email' => SampleData::REVIEWER, 'role_id' => $this->admin->role_id]);
        $sample = InfoMaterial::factory()->create(['author_id' => $reviewer->id, 'status' => 'published']);
        $own = InfoMaterial::factory()->create(['author_id' => $this->admin->id, 'status' => 'published']);
        $seeder = $this->guideSeeder([['%PDF-1', '%PDF-1'], ['%PDF-2', '%PDF-2']]);
        $seeder->run();
        $seeder->run();
        $guides = InfoMaterial::where('title', 'like', 'Guide %')->orderBy('id')->get();
        $this->assertCount(2, $guides);
        $this->assertCount(2, Storage::disk('local')->allFiles());
        $this->assertSame(['published'], $guides->pluck('status.value')->unique()->all());
        $this->assertSame([$this->admin->id], $guides->pluck('author_id')->unique()->all());
        $this->assertStringContainsString("DA, 2017\nOrihinal nga kopya: https://guides.test/0.pdf", $guides[0]->body);
        $this->assertStringContainsString('niadtong 2017', $guides[0]->body);
        $this->assertSame('archived', $sample->fresh()->status->value);
        $this->assertSame('published', $own->fresh()->status->value);
        $this->assertSame('%PDF-1', $this->actingAs($this->admin)->get("/admin/materials/{$guides[0]->id}/download")->assertOk()->streamedContent());
        app(SampleData::class)->remove();
        $this->assertSame(3, InfoMaterial::count());
        $this->assertCount(2, Storage::disk('local')->allFiles());
    }

    public function test_an_unexpected_file_adds_nothing(): void
    {
        $large = '%PDF-'.str_repeat('x', 5 * 1024 * 1024);
        foreach ([['%PDF-changed', '%PDF-2'], ['<html>', '<html>'], [$large, $large]] as $bad) {
            try {
                $this->guideSeeder([['%PDF-1', '%PDF-1'], $bad])->run();
                $this->fail('The file was accepted.');
            } catch (RuntimeException $error) {
                $this->assertStringContainsString('Guide 1', $error->getMessage());
            }
            $this->assertSame(0, InfoMaterial::count());
            $this->assertSame([], Storage::disk('local')->allFiles());
        }
    }

    public function test_a_failed_save_removes_stored_files(): void
    {
        $seeder = $this->guideSeeder([['%PDF-1', '%PDF-1'], ['%PDF-2', '%PDF-2']]);
        InfoMaterial::creating(fn ($item) => $item->title === 'Guide 1' ? throw new RuntimeException('Stopped') : null);
        $this->assertThrows(fn () => $seeder->run(), RuntimeException::class, 'Stopped');
        $this->assertSame(0, InfoMaterial::count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_the_real_list_uses_official_https_addresses(): void
    {
        $guides = PhilippineGuideSeeder::guides();
        $this->assertCount(9, $guides);
        $this->assertCount(9, array_unique(array_column($guides, 6)));
        foreach ($guides as $guide) {
            $this->assertMatchesRegularExpression('~^https://(caraga|rcef)\.da\.gov\.ph/.+\.pdf$~', $guide[5]);
            $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $guide[6]);
        }
    }
}
