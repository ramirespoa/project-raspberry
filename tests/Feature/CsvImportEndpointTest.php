<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Infrastructure\Import\AwardDataBootstrapper;
use App\Infrastructure\Import\CsvImportException;
use Tests\Support\InteractsWithAwardFixtures;
use Tests\TestCase;

class CsvImportEndpointTest extends TestCase
{
    use InteractsWithAwardFixtures;

    public function test_invalid_line_fails_import_without_partial_result(): void
    {
        $path = $this->writeFixture('invalid-line.csv', $this->csv(
            '2000;Good;S;Alice;yes',
            'not-a-year;Bad;S;Bob;yes',
        ));

        config(['awards.csv_path' => $path]);

        /** @var AwardDataBootstrapper $bootstrapper */
        $bootstrapper = $this->app->make(AwardDataBootstrapper::class);
        $bootstrapper->resetForTesting();

        try {
            $bootstrapper->ensureLoaded($path);
            $this->fail('Expected CsvImportException was not thrown.');
        } catch (CsvImportException $exception) {
            $this->assertStringContainsString('line 3', $exception->getMessage());
        }

        $this->assertDatabaseCount('movies', 0);
    }

    public function test_header_with_utf8_bom_is_accepted(): void
    {
        $path = $this->writeFixture('bom.csv', "\xEF\xBB\xBFyear;title;studios;producers;winner\n2000;A;S;Alice;yes\n2001;B;S;Alice;yes\n");
        $this->bootAwardsFromFixture($path);

        $response = $this->getJson($this->endpoint());
        $response->assertOk();
        $this->assertSame('Alice', $response->json('min.0.producer'));
        $this->assertSame(1, $response->json('min.0.interval'));
    }

    public function test_producer_name_with_control_character_is_rejected(): void
    {
        $path = $this->writeFixture('control-char.csv', $this->csv(
            "2000;A;S;Alice\x01Bob;yes",
        ));

        config(['awards.csv_path' => $path]);

        /** @var AwardDataBootstrapper $bootstrapper */
        $bootstrapper = $this->app->make(AwardDataBootstrapper::class);
        $bootstrapper->resetForTesting();

        $this->expectException(CsvImportException::class);
        $this->expectExceptionMessage('control characters');
        $bootstrapper->ensureLoaded($path);
    }

    public function test_giant_producer_name_is_rejected(): void
    {
        $giant = str_repeat('A', 201);
        $path = $this->writeFixture('giant-name.csv', $this->csv(
            "2000;A;S;{$giant};yes",
        ));

        config(['awards.csv_path' => $path]);

        /** @var AwardDataBootstrapper $bootstrapper */
        $bootstrapper = $this->app->make(AwardDataBootstrapper::class);
        $bootstrapper->resetForTesting();

        $this->expectException(CsvImportException::class);
        $this->expectExceptionMessage('exceeds 200 characters');
        $bootstrapper->ensureLoaded($path);
    }
}
