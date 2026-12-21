<?php

namespace Tests\Architecture;

use Illuminate\Support\Arr;
use PHPUnit\Framework\TestCase;

class DomainTest extends TestCase
{
    public function test_domain_does_not_depend_on_laravel_or_application_layers(): void
    {
        $root = dirname(__DIR__, 2).'/app/Domain';
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root)) as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }
            $source = file_get_contents($file->getPathname());
            foreach (['Illuminate', 'App\\Http', 'App\\Services', 'App\\Models'] as $prefix) {
                $this->assertStringNotContainsString($prefix.'\\', $source, $file->getPathname());
            }
        }
    }

    public function test_translation_keys_match(): void
    {
        $base = dirname(__DIR__, 2).'/lang/';
        foreach (['fil', 'ceb'] as $locale) {
            foreach (glob($base.'en/*.php') as $file) {
                $this->assertEqualsCanonicalizing(array_keys(Arr::dot(require $file)), array_keys(Arr::dot(require $base.$locale.'/'.basename($file))));
            }
        }
    }
}
