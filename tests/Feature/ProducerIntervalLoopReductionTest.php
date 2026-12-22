<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\Awards\Services\ProducerIntervalCalculator;
use Tests\Support\InteractsWithAwardFixtures;
use Tests\TestCase;

class ProducerIntervalLoopReductionTest extends TestCase
{
    use InteractsWithAwardFixtures;

    public function test_official_dataset_still_matches_oracle_after_single_pass_calculation(): void
    {
        $response = $this->getJson($this->endpoint());

        $response->assertOk();
        $this->assertTrue(collect($response->json('min'))->contains([
            'producer' => 'Joel Silver',
            'interval' => 1,
            'previousWin' => 1990,
            'followingWin' => 1991,
        ]));
        $this->assertTrue(collect($response->json('max'))->contains([
            'producer' => 'Matthew Vaughn',
            'interval' => 13,
            'previousWin' => 2002,
            'followingWin' => 2015,
        ]));
    }

    public function test_single_pass_keeps_adjacent_pairs_and_all_ties(): void
    {
        $path = $this->writeFixture('loop-reduction.csv', $this->csv(
            '2000;A;S;Alice;yes',
            '2001;B;S;Alice;yes',
            '2002;C;S;Alice;yes',
            '2010;D;S;Bob;yes',
            '2011;E;S;Bob;yes',
            '2000;F;S;Carol;yes',
            '2015;G;S;Carol;yes',
        ));
        $this->bootAwardsFromFixture($path);

        $response = $this->getJson($this->endpoint());

        $response->assertOk()->assertExactJson([
            'min' => [
                [
                    'producer' => 'Alice',
                    'interval' => 1,
                    'previousWin' => 2000,
                    'followingWin' => 2001,
                ],
                [
                    'producer' => 'Alice',
                    'interval' => 1,
                    'previousWin' => 2001,
                    'followingWin' => 2002,
                ],
                [
                    'producer' => 'Bob',
                    'interval' => 1,
                    'previousWin' => 2010,
                    'followingWin' => 2011,
                ],
            ],
            'max' => [
                [
                    'producer' => 'Carol',
                    'interval' => 15,
                    'previousWin' => 2000,
                    'followingWin' => 2015,
                ],
            ],
        ]);
    }

    public function test_calculator_reaches_result_with_a_single_data_loop(): void
    {
        $method = new \ReflectionMethod(ProducerIntervalCalculator::class, 'calculate');
        $file = $method->getFileName();
        $this->assertNotFalse($file);

        $lines = file($file);
        $this->assertNotFalse($lines);

        $body = implode('', array_slice(
            $lines,
            $method->getStartLine() - 1,
            $method->getEndLine() - $method->getStartLine() + 1,
        ));

        $this->assertSame(1, preg_match_all('/\bforeach\s*\(/', $body));
        $this->assertSame(0, preg_match_all('/\bfor\s*\(/', $body));
        $this->assertSame(0, preg_match_all('/\bwhile\s*\(/', $body));
        $this->assertDoesNotMatchRegularExpression('/\barray_filter\s*\(/', $body);
        $this->assertDoesNotMatchRegularExpression('/\barray_column\s*\(/', $body);
        $this->assertDoesNotMatchRegularExpression('/\bmin\s*\(/', $body);
        $this->assertDoesNotMatchRegularExpression('/\bmax\s*\(/', $body);
    }
}
