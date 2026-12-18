<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\Support\InteractsWithAwardFixtures;
use Tests\TestCase;

class ProducerAwardEndpointTest extends TestCase
{
    use InteractsWithAwardFixtures;

    public function test_official_dataset_returns_joel_silver_min_and_matthew_vaughn_max(): void
    {
        $response = $this->getJson($this->endpoint());

        $response->assertOk();
        $response->assertExactJson([
            'min' => $response->json('min'),
            'max' => $response->json('max'),
        ]);

        $payload = $response->json();
        $this->assertIsArray($payload['min']);
        $this->assertIsArray($payload['max']);
        $this->assertNotEmpty($payload['min']);
        $this->assertNotEmpty($payload['max']);

        $minIntervals = array_unique(array_column($payload['min'], 'interval'));
        $maxIntervals = array_unique(array_column($payload['max'], 'interval'));
        $this->assertSame([1], array_values($minIntervals));
        $this->assertSame([13], array_values($maxIntervals));

        $this->assertTrue(collect($payload['min'])->contains(
            fn (array $row): bool => $row === [
                'producer' => 'Joel Silver',
                'interval' => 1,
                'previousWin' => 1990,
                'followingWin' => 1991,
            ],
        ));

        $this->assertTrue(collect($payload['max'])->contains(
            fn (array $row): bool => $row === [
                'producer' => 'Matthew Vaughn',
                'interval' => 13,
                'previousWin' => 2002,
                'followingWin' => 2015,
            ],
        ));

        foreach (array_merge($payload['min'], $payload['max']) as $row) {
            $this->assertSame(['producer', 'interval', 'previousWin', 'followingWin'], array_keys($row));
            $this->assertIsString($row['producer']);
            $this->assertIsInt($row['interval']);
            $this->assertIsInt($row['previousWin']);
            $this->assertIsInt($row['followingWin']);
            $this->assertSame($row['interval'], $row['followingWin'] - $row['previousWin']);
        }
    }

    public function test_unknown_query_parameters_are_ignored(): void
    {
        $response = $this->getJson($this->endpoint().'?foo=bar&limit=10');

        $response->assertOk();
        $this->assertArrayHasKey('min', $response->json());
        $this->assertArrayHasKey('max', $response->json());
    }
}
