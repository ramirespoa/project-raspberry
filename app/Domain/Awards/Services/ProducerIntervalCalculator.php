<?php

declare(strict_types=1);

namespace App\Domain\Awards\Services;

use Illuminate\Support\Facades\DB;
use RuntimeException;

final class ProducerIntervalCalculator
{
    private const MAX_WINS = 1_000_000;

    /**
     * @return array{min: list<array{producer: string, interval: int, previousWin: int, followingWin: int}>, max: list<array{producer: string, interval: int, previousWin: int, followingWin: int}>}
     */
    public function calculate(): array
    {
        $rows = DB::table('producers')
            ->join('movie_producer', 'producers.id', '=', 'movie_producer.producer_id')
            ->join('movies', 'movies.id', '=', 'movie_producer.movie_id')
            ->where('movies.winner', true)
            ->orderBy('producers.id')
            ->orderBy('movies.year')
            ->orderBy('movies.id')
            ->get([
                'producers.id as producer_id',
                'producers.name as producer',
                'movies.year as year',
            ]);

        if ($rows->count() > self::MAX_WINS) {
            throw new RuntimeException('Exceeded maximum number of winning associations to process.');
        }

        /** @var array<int, array{producer: string, years: list<int>}> $byProducer */
        $byProducer = [];

        foreach ($rows as $row) {
            $producerId = (int) $row->producer_id;
            if (! isset($byProducer[$producerId])) {
                $byProducer[$producerId] = [
                    'producer' => (string) $row->producer,
                    'years' => [],
                ];
            }
            $byProducer[$producerId]['years'][] = (int) $row->year;
        }

        $intervals = [];

        foreach ($byProducer as $entry) {
            $years = $entry['years'];
            sort($years, SORT_NUMERIC);

            $count = count($years);
            for ($i = 1; $i < $count; $i++) {
                $previous = $years[$i - 1];
                $following = $years[$i];
                $intervals[] = [
                    'producer' => $entry['producer'],
                    'interval' => $following - $previous,
                    'previousWin' => $previous,
                    'followingWin' => $following,
                ];
            }
        }

        if ($intervals === []) {
            return ['min' => [], 'max' => []];
        }

        $minInterval = min(array_column($intervals, 'interval'));
        $maxInterval = max(array_column($intervals, 'interval'));

        $min = array_values(array_filter(
            $intervals,
            static fn (array $item): bool => $item['interval'] === $minInterval,
        ));
        $max = array_values(array_filter(
            $intervals,
            static fn (array $item): bool => $item['interval'] === $maxInterval,
        ));

        return [
            'min' => $this->sortPairs($min),
            'max' => $this->sortPairs($max),
        ];
    }

    /**
     * @param  list<array{producer: string, interval: int, previousWin: int, followingWin: int}>  $pairs
     * @return list<array{producer: string, interval: int, previousWin: int, followingWin: int}>
     */
    private function sortPairs(array $pairs): array
    {
        usort(
            $pairs,
            static function (array $a, array $b): int {
                $byProducer = strcmp($a['producer'], $b['producer']);
                if ($byProducer !== 0) {
                    return $byProducer;
                }

                if ($a['previousWin'] !== $b['previousWin']) {
                    return $a['previousWin'] <=> $b['previousWin'];
                }

                return $a['followingWin'] <=> $b['followingWin'];
            },
        );

        return $pairs;
    }
}
