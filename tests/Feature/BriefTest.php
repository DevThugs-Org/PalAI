<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BriefTest extends TestCase
{
    public function test_brief_requires_note_and_configuration(): void
    {
        config(['services.openai.key' => null]);
        $this->postJson('/brief')->assertUnprocessable();
        $this->postJson('/brief', ['note' => 'Yellow leaves'])->assertStatus(503);
    }

    public function test_brief_returns_model_text(): void
    {
        config(['services.openai.key' => 'test']);
        Http::fake(['*' => Http::response(['choices' => [['message' => ['content' => 'Inspect leaves']]]])]);
        $this->postJson('/brief', ['note' => 'Yellow leaves'])->assertOk()->assertJson(['brief' => 'Inspect leaves']);
    }

    public function test_empty_provider_content_is_rejected(): void
    {
        config(['services.openai.key' => 'test']);
        Http::fake(['*' => Http::response(['choices' => [['message' => ['content' => ' ']]]])]);
        $this->postJson('/brief', ['note' => 'Dry soil'])->assertStatus(502);
    }

    public function test_connection_failure_is_recoverable(): void
    {
        config(['services.openai.key' => 'test']);
        Http::fake(['*' => Http::failedConnection()]);
        $this->postJson('/brief', ['note' => 'Dry soil'])->assertStatus(503);
    }

    public function test_sixth_request_is_throttled(): void
    {
        config(['services.openai.key' => 'test']);
        Http::fake(['*' => Http::response(['choices' => [['message' => ['content' => 'Inspect soil']]]])]);
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/brief', ['note' => 'Dry soil'])->assertOk();
        }
        $this->postJson('/brief', ['note' => 'Dry soil'])->assertStatus(429);
        Http::assertSentCount(5);
    }
}
