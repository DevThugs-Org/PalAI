<?php

namespace Tests\Feature;

use Database\Seeders\AdminDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class AdminDemoTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_seeder_refuses_the_suite_database(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('palai_demo');
        (new AdminDemoSeeder)->run();
    }
}
