<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Infrastructure\Import\AwardDataBootstrapper;

trait InteractsWithAwardFixtures
{
    protected function endpoint(): string
    {
        return '/api/v1/awards/golden-raspberry/worst-picture/producers/intervals';
    }

    protected function writeFixture(string $filename, string $contents): string
    {
        $directory = storage_path('app/data/fixtures');
        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $path = $directory.'/'.$filename;
        file_put_contents($path, $contents);

        return $path;
    }

    protected function bootAwardsFromFixture(string $path): void
    {
        config(['awards.csv_path' => $path]);

        /** @var AwardDataBootstrapper $bootstrapper */
        $bootstrapper = $this->app->make(AwardDataBootstrapper::class);
        $bootstrapper->resetForTesting();
        $bootstrapper->ensureLoaded($path);
    }

    protected function csv(string ...$rows): string
    {
        return "year;title;studios;producers;winner\n".implode("\n", $rows)."\n";
    }
}
