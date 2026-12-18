<?php

declare(strict_types=1);

namespace App\Providers;

use App\Domain\Awards\Services\ProducerIntervalCalculator;
use App\Infrastructure\Import\AwardDataBootstrapper;
use App\Infrastructure\Import\AwardDataImporter;
use App\Infrastructure\Import\CsvMovieReader;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(CsvMovieReader::class);
        $this->app->singleton(AwardDataImporter::class);
        $this->app->singleton(AwardDataBootstrapper::class);
        $this->app->singleton(ProducerIntervalCalculator::class);
    }

    public function boot(): void
    {
        //
    }
}
