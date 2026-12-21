<?php

namespace Tests\Feature;

use App\Domain\CropHealth\Contracts\DiseaseClassifier;
use App\Domain\CropHealth\Enums\DiseaseLabel;
use App\Domain\CropHealth\ValueObjects\ClassificationResult;
use App\Domain\CropHealth\ValueObjects\Confidence;
use App\Jobs\ProcessDiseaseAssessment;
use App\Models\CropSeason;
use App\Models\DiseaseAssessment;
use App\Models\Expense;
use App\Models\Farm;
use App\Models\FarmPlot;
use App\Models\Harvest;
use App\Models\User;
use App\Services\DiseaseAssessmentService;
use App\Services\ForecastService;
use App\Services\WeatherService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CropHealthClimateTest extends TestCase
{
    use RefreshDatabase;

    public function test_farmer_pages_and_climate_access(): void
    {
        Http::preventStrayRequests();
        config(['services.weather.url' => null]);
        $season = CropSeason::factory()->create();
        $farm = $season->farmPlot->farm;
        $this->actingAs($farm->user);
        foreach (['weather', 'forecasts', 'disease'] as $resource) {
            $this->get(route("farmer.$resource.index"))->assertOk()->assertSee($farm->name);
        }
        $this->actingAs(User::factory()->create());
        foreach (['weather', 'forecasts'] as $resource) {
            $this->get(route("farmer.$resource.index", ['farm' => $farm->id]))->assertForbidden();
        }
    }

    public function test_upload_private_result_and_duplicate_job(): void
    {
        Storage::fake('local');
        Queue::fake();
        $season = CropSeason::factory()->create();
        $user = $season->farmPlot->farm->user;
        $this->actingAs($user)->post(route('farmer.disease.store'), ['crop_season_id' => $season->id, 'image' => UploadedFile::fake()->image('leaf.png')])->assertRedirect();
        $a = DiseaseAssessment::firstOrFail();
        Queue::assertPushed(ProcessDiseaseAssessment::class);
        $this->instance(DiseaseClassifier::class, new class implements DiseaseClassifier
        {
            public function classify(string $jpeg): ClassificationResult
            {
                if (! str_starts_with($jpeg, "\xff\xd8")) {
                    throw new \RuntimeException;
                }

                return new ClassificationResult(DiseaseLabel::LeafBlast, new Confidence(.95), 'v1');
            }
        });
        $job = new ProcessDiseaseAssessment($a->id);
        $job->handle(app(DiseaseAssessmentService::class));
        $job->handle(app(DiseaseAssessmentService::class));
        $this->assertDatabaseCount('advisories', 1);
        config(['services.inference.advisories_reviewed' => false]);
        $this->get(route('farmer.disease.show', $a))->assertOk()->assertSee('Possible leaf blast')->assertSee('AI')->assertDontSee(__('advisories.v1.leaf_blast'));
        config(['services.inference.advisories_reviewed' => true]);
        $this->get(route('farmer.disease.show', $a))->assertSee(__('advisories.v1.leaf_blast'));
        $this->get(route('farmer.disease.photo', $a))->assertOk();
        $this->actingAs(User::factory()->create())->get(route('farmer.disease.photo', $a))->assertForbidden();
    }

    public function test_timeout_unknown_label_retry_and_uncertainty(): void
    {
        Storage::fake('local');
        Queue::fake();
        $a = DiseaseAssessment::factory()->create();
        Storage::disk('local')->put($a->image_path, 'jpeg');
        config(['services.inference.url' => 'https://model.test', 'services.inference.token' => 'test']);
        Http::fakeSequence()->pushFailedConnection()->push(['label' => 'unknown', 'confidence' => 1, 'model_version' => '1'])->push(['label' => 'leaf_blast', 'confidence' => .25, 'model_version' => '1']);
        $s = app(DiseaseAssessmentService::class);
        foreach ([1, 2] as $attempt) {
            try {
                $s->process($a->id);
                $this->fail();
            } catch (\RuntimeException $e) {
                $this->assertSame('Classification unavailable', $e->getMessage());
            }
        }
        (new ProcessDiseaseAssessment($a->id))->failed(null);
        $this->assertSame('failed', $a->refresh()->status->value);
        $s->retry($a);
        $s->process($a->id);
        $this->assertSame('uncertain', $a->refresh()->advisory->template_key);
    }

    public function test_weather_cache_and_fallback(): void
    {
        config(['services.weather.url' => 'https://weather.test']);
        Http::fakeSequence()->push(['temperature_c' => 30, 'observed_at' => now()->toIso8601String()])->pushStatus(503);
        $farm = new Farm(['latitude' => 10.12345, 'longitude' => 123.4567]);
        $s = app(WeatherService::class);
        $this->assertEquals(30, $s->current($farm)->temperatureC);
        $s->current($farm);
        Http::assertSentCount(1);
        Http::assertSent(fn ($r) => $r->url() === 'https://weather.test?latitude=10.12&longitude=123.46');
        $this->travel(16)->minutes();
        $this->assertEquals(30, $s->current($farm)->temperatureC);
        Http::assertSentCount(2);
    }

    public function test_forecast_minimum_and_totals(): void
    {
        $farm = Farm::factory()->create();
        $plot = FarmPlot::factory()->for($farm)->create();
        $s = app(ForecastService::class);
        foreach ([1, 2, 3] as $i) {
            $season = CropSeason::factory()->create(['farm_plot_id' => $plot->id, 'ended_on' => today(), 'status' => 'harvested']);
            Harvest::factory()->create(['crop_season_id' => $season->id, 'quantity_kg' => 10 * $i]);
            Expense::factory()->create(['crop_season_id' => $season->id]);
            if ($i < 3) {
                $this->assertNull($s->estimate($farm)['kg']['mean']);
            }
        }
        $this->assertEquals(20, $s->estimate($farm)['kg']['mean']);
        $this->assertEquals(5000, $s->estimate($farm)['centavos']['mean']);
    }
}
