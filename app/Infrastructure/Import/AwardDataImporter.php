<?php

declare(strict_types=1);

namespace App\Infrastructure\Import;

use App\Models\Movie;
use App\Models\Producer;
use Illuminate\Support\Facades\DB;

final class AwardDataImporter
{
    public function __construct(
        private readonly CsvMovieReader $reader,
    ) {}

    /**
     * @param  list<MovieRecord>|null  $records
     */
    public function importFromPath(string $path, ?array $records = null): int
    {
        $records ??= $this->reader->read($path);

        return DB::transaction(function () use ($records): int {
            $imported = 0;
            $producerCache = [];

            foreach ($records as $record) {
                $movie = Movie::query()->create([
                    'year' => $record->year,
                    'title' => $record->title,
                    'winner' => $record->winner,
                ]);

                $producerIds = [];
                foreach ($record->producers as $producerName) {
                    $key = $this->reader->normalizeProducerKey($producerName);

                    if (! isset($producerCache[$key])) {
                        $producer = Producer::query()->firstOrCreate(
                            ['normalized_name' => $key],
                            ['name' => $producerName],
                        );
                        $producerCache[$key] = $producer->id;
                    }

                    $producerIds[] = $producerCache[$key];
                }

                $movie->producers()->syncWithoutDetaching(array_values(array_unique($producerIds)));
                $imported++;
            }

            DB::table('award_data_meta')->updateOrInsert(
                ['key' => 'csv_imported'],
                ['value' => '1', 'created_at' => now()],
            );

            return $imported;
        });
    }
}
