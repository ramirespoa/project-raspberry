<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Infrastructure\Import\AwardDataBootstrapper;
use Tests\Support\InteractsWithAwardFixtures;
use Tests\TestCase;

class ApiSecurityTest extends TestCase
{
    use InteractsWithAwardFixtures;

    public function test_post_method_is_not_allowed(): void
    {
        $this->postJson($this->endpoint())
            ->assertStatus(405);
    }

    public function test_unknown_route_returns_404_without_stack_trace_when_debug_disabled(): void
    {
        config(['app.debug' => false]);

        $response = $this->getJson('/api/v1/nao-existe');

        $response->assertNotFound();
        $body = $response->getContent() ?: '';
        $this->assertStringNotContainsString('stack', mb_strtolower($body));
        $this->assertStringNotContainsString(base_path(), $body);
        $this->assertStringNotContainsString('Laravel', $body);
    }

    public function test_security_headers_are_present_on_endpoint(): void
    {
        $response = $this->getJson($this->endpoint());

        $response->assertOk();
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'no-referrer');
        $this->assertStringContainsString(
            'no-store',
            (string) $response->headers->get('Cache-Control'),
        );
    }

    public function test_internal_error_does_not_leak_paths_when_debug_is_false(): void
    {
        config(['app.debug' => false]);

        $path = $this->writeFixture('missing-will-fail.csv', $this->csv('2000;A;S;Alice;yes'));
        @unlink($path);
        config(['awards.csv_path' => $path]);

        /** @var AwardDataBootstrapper $bootstrapper */
        $bootstrapper = $this->app->make(AwardDataBootstrapper::class);
        $bootstrapper->resetForTesting();

        $response = $this->getJson($this->endpoint());

        $response->assertStatus(500);
        $body = $response->getContent() ?: '';
        $this->assertStringNotContainsString(storage_path(), $body);
        $this->assertStringNotContainsString('CsvImportException', $body);
        $this->assertStringNotContainsString('.php', $body);
    }
}
