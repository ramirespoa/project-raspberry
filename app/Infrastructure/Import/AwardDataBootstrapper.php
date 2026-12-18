<?php

declare(strict_types=1);

namespace App\Infrastructure\Import;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Throwable;

final class AwardDataBootstrapper
{
    private bool $loaded = false;

    public function __construct(
        private readonly AwardDataImporter $importer,
    ) {}

    public function ensureLoaded(?string $csvPath = null): void
    {
        if ($this->loaded) {
            return;
        }

        $path = $csvPath ?? (string) config('awards.csv_path');

        try {
            $this->prepareConnection();
            $this->ensureSchema();

            if (! $this->isImported()) {
                $this->importer->importFromPath($path);
            }

            $this->loaded = true;
        } catch (Throwable $exception) {
            Log::error('Award data bootstrap failed', [
                'message' => $exception->getMessage(),
                'exception' => $exception::class,
            ]);

            throw $exception;
        }
    }

    public function isLoaded(): bool
    {
        return $this->loaded;
    }

    public function resetForTesting(): void
    {
        $this->loaded = false;
    }

    private function prepareConnection(): void
    {
        $connection = DB::connection();
        $connection->getPdo();

        if ($connection->getDriverName() === 'sqlite') {
            $connection->getPdo()->exec('PRAGMA foreign_keys = ON');
        }
    }

    private function ensureSchema(): void
    {
        if (Schema::hasTable('movies') && Schema::hasTable('producers') && Schema::hasTable('movie_producer')) {
            return;
        }

        Artisan::call('migrate', [
            '--force' => true,
        ]);
    }

    private function isImported(): bool
    {
        if (! Schema::hasTable('award_data_meta')) {
            return false;
        }

        return DB::table('award_data_meta')
            ->where('key', 'csv_imported')
            ->where('value', '1')
            ->exists();
    }
}
