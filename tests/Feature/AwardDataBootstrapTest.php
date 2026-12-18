<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Infrastructure\Import\AwardDataBootstrapper;
use App\Infrastructure\Import\CsvImportException;
use App\Infrastructure\Import\CsvMovieReader;
use App\Models\Movie;
use App\Models\Producer;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AwardDataBootstrapTest extends TestCase
{
    public function test_bootstrap_loads_official_csv_into_memory_sqlite(): void
    {
        /** @var AwardDataBootstrapper $bootstrapper */
        $bootstrapper = $this->app->make(AwardDataBootstrapper::class);
        $bootstrapper->ensureLoaded();

        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        $this->assertSame(206, Movie::query()->count());
        $this->assertSame(42, Movie::query()->where('winner', true)->count());
        $this->assertGreaterThan(0, Producer::query()->count());

        $joel = Producer::query()->where('normalized_name', 'joel silver')->first();
        $this->assertNotNull($joel);
        $this->assertSame('Joel Silver', $joel->name);

        $joelWins = $joel->movies()->where('winner', true)->orderBy('year')->pluck('year')->all();
        $this->assertSame([1990, 1991], $joelWins);

        // Idempotent on the same connection / singleton.
        $bootstrapper->ensureLoaded();
        $this->assertSame(206, Movie::query()->count());
    }

    public function test_reader_splits_producers_with_comma_and_and(): void
    {
        /** @var CsvMovieReader $reader */
        $reader = $this->app->make(CsvMovieReader::class);

        $names = $reader->splitProducers('Bob Cavallo, Joe Ruffalo and Steve Fargnoli');
        $this->assertSame(['Bob Cavallo', 'Joe Ruffalo', 'Steve Fargnoli'], $names);

        $names = $reader->splitProducers('Debra Hayward, Tim Bevan, Eric Fellner, and Tom Hooper');
        $this->assertSame(['Debra Hayward', 'Tim Bevan', 'Eric Fellner', 'Tom Hooper'], $names);
    }

    public function test_reader_rejects_invalid_year_without_partial_import(): void
    {
        $path = storage_path('app/data/invalid-year.csv');
        file_put_contents($path, "year;title;studios;producers;winner\n1800;Bad;Studio;Alice;yes\n");

        try {
            $this->expectException(CsvImportException::class);

            /** @var AwardDataBootstrapper $bootstrapper */
            $bootstrapper = $this->app->make(AwardDataBootstrapper::class);
            $bootstrapper->resetForTesting();
            $bootstrapper->ensureLoaded($path);
        } finally {
            @unlink($path);
        }
    }
}
