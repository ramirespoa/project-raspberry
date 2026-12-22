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
        // Wins grouped by producer and chronological year so consecutive rows
        // of the same producer are always adjacent previous → following.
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

        $min = [];
        $max = [];
        $minInterval = null;
        $maxInterval = null;
        $previousProducerId = null;
        $previousYear = null;

        foreach ($rows as $row) {
            $producerId = (int) $row->producer_id;
            $year = (int) $row->year;

            if ($previousProducerId === $producerId && $previousYear !== null) {
                $interval = $year - $previousYear;
                $pair = [
                    'producer' => (string) $row->producer,
                    'interval' => $interval,
                    'previousWin' => $previousYear,
                    'followingWin' => $year,
                ];

                if ($minInterval === null || $interval < $minInterval) {
                    $minInterval = $interval;
                    $min = [$pair];
                } elseif ($interval === $minInterval) {
                    $min[] = $pair;
                }

                if ($maxInterval === null || $interval > $maxInterval) {
                    $maxInterval = $interval;
                    $max = [$pair];
                } elseif ($interval === $maxInterval) {
                    $max[] = $pair;
                }
            }

            $previousProducerId = $producerId;
            $previousYear = $year;
        }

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
