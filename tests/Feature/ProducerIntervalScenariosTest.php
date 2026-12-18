<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\Support\InteractsWithAwardFixtures;
use Tests\TestCase;

class ProducerIntervalScenariosTest extends TestCase
{
    use InteractsWithAwardFixtures;

    public function test_producer_with_single_win_does_not_generate_interval(): void
    {
        $path = $this->writeFixture('single-win.csv', $this->csv(
            '2000;Only One;Studio;Alice;yes',
            '2001;Other;Studio;Bob;yes',
        ));
        $this->bootAwardsFromFixture($path);

        $response = $this->getJson($this->endpoint());
        $response->assertOk()->assertExactJson(['min' => [], 'max' => []]);
    }

    public function test_two_producers_on_same_winning_film_both_receive_win(): void
    {
        $path = $this->writeFixture('shared-win.csv', $this->csv(
            '2000;Film A;Studio;Alice and Bob;yes',
            '2005;Film B;Studio;Alice;yes',
            '2010;Film C;Studio;Bob;yes',
        ));
        $this->bootAwardsFromFixture($path);

        $response = $this->getJson($this->endpoint());
        $response->assertOk();

        $this->assertEqualsCanonicalizing([
            [
                'producer' => 'Alice',
                'interval' => 5,
                'previousWin' => 2000,
                'followingWin' => 2005,
            ],
            [
                'producer' => 'Bob',
                'interval' => 10,
                'previousWin' => 2000,
                'followingWin' => 2010,
            ],
        ], array_merge($response->json('min'), $response->json('max')));
    }

    public function test_three_or_more_wins_compare_only_adjacent_years(): void
    {
        $path = $this->writeFixture('three-wins.csv', $this->csv(
            '1990;A;S;Alice;yes',
            '1991;B;S;Alice;yes',
            '1995;C;S;Alice;yes',
            '2000;D;S;Alice;yes',
        ));
        $this->bootAwardsFromFixture($path);

        $response = $this->getJson($this->endpoint());
        $response->assertOk();

        $this->assertSame([
            [
                'producer' => 'Alice',
                'interval' => 1,
                'previousWin' => 1990,
                'followingWin' => 1991,
            ],
        ], $response->json('min'));

        $this->assertSame([
            [
                'producer' => 'Alice',
                'interval' => 5,
                'previousWin' => 1995,
                'followingWin' => 2000,
            ],
        ], $response->json('max'));
    }

    public function test_min_tie_returns_all_tied_pairs(): void
    {
        $path = $this->writeFixture('min-tie.csv', $this->csv(
            '2000;A;S;Alice;yes',
            '2001;B;S;Alice;yes',
            '2010;C;S;Bob;yes',
            '2011;D;S;Bob;yes',
            '2000;E;S;Carol;yes',
            '2010;F;S;Carol;yes',
        ));
        $this->bootAwardsFromFixture($path);

        $response = $this->getJson($this->endpoint());
        $response->assertOk();

        $this->assertSame([
            [
                'producer' => 'Alice',
                'interval' => 1,
                'previousWin' => 2000,
                'followingWin' => 2001,
            ],
            [
                'producer' => 'Bob',
                'interval' => 1,
                'previousWin' => 2010,
                'followingWin' => 2011,
            ],
        ], $response->json('min'));
    }

    public function test_max_tie_returns_all_tied_pairs(): void
    {
        $path = $this->writeFixture('max-tie.csv', $this->csv(
            '2000;A;S;Alice;yes',
            '2010;B;S;Alice;yes',
            '2001;C;S;Bob;yes',
            '2011;D;S;Bob;yes',
            '2005;E;S;Carol;yes',
            '2006;F;S;Carol;yes',
        ));
        $this->bootAwardsFromFixture($path);

        $response = $this->getJson($this->endpoint());
        $response->assertOk();

        $this->assertSame([
            [
                'producer' => 'Alice',
                'interval' => 10,
                'previousWin' => 2000,
                'followingWin' => 2010,
            ],
            [
                'producer' => 'Bob',
                'interval' => 10,
                'previousWin' => 2001,
                'followingWin' => 2011,
            ],
        ], $response->json('max'));
    }

    public function test_same_producer_multiple_extreme_pairs_are_all_returned(): void
    {
        $path = $this->writeFixture('multi-extreme.csv', $this->csv(
            '2000;A;S;Alice;yes',
            '2001;B;S;Alice;yes',
            '2002;C;S;Alice;yes',
            '2010;D;S;Bob;yes',
            '2020;E;S;Bob;yes',
        ));
        $this->bootAwardsFromFixture($path);

        $response = $this->getJson($this->endpoint());
        $response->assertOk();

        $this->assertSame([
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
        ], $response->json('min'));
    }

    public function test_two_wins_same_year_different_films_yield_interval_zero(): void
    {
        $path = $this->writeFixture('same-year.csv', $this->csv(
            '2000;A;S;Alice;yes',
            '2000;B;S;Alice;yes',
            '2010;C;S;Bob;yes',
            '2015;D;S;Bob;yes',
        ));
        $this->bootAwardsFromFixture($path);

        $response = $this->getJson($this->endpoint());
        $response->assertOk();

        $this->assertSame([
            [
                'producer' => 'Alice',
                'interval' => 0,
                'previousWin' => 2000,
                'followingWin' => 2000,
            ],
        ], $response->json('min'));
    }

    public function test_duplicate_producer_on_same_line_counts_once(): void
    {
        $path = $this->writeFixture('dup-line.csv', $this->csv(
            '2000;A;S;Alice and Alice;yes',
            '2005;B;S;Alice;yes',
        ));
        $this->bootAwardsFromFixture($path);

        $response = $this->getJson($this->endpoint());
        $response->assertOk()->assertJsonCount(1, 'min')->assertJsonCount(1, 'max');
        $this->assertSame(5, $response->json('min.0.interval'));
    }

    public function test_varied_separators_and_extra_spaces(): void
    {
        $path = $this->writeFixture('separators.csv', $this->csv(
            '2000;A;S;Alice ,  Bob and Carol;yes',
            '2001;B;S;Alice;yes',
            '2001;C;S;Bob;yes',
            '2001;D;S;Carol;yes',
        ));
        $this->bootAwardsFromFixture($path);

        $response = $this->getJson($this->endpoint());
        $response->assertOk();

        $this->assertSame([
            [
                'producer' => 'Alice',
                'interval' => 1,
                'previousWin' => 2000,
                'followingWin' => 2001,
            ],
            [
                'producer' => 'Bob',
                'interval' => 1,
                'previousWin' => 2000,
                'followingWin' => 2001,
            ],
            [
                'producer' => 'Carol',
                'interval' => 1,
                'previousWin' => 2000,
                'followingWin' => 2001,
            ],
        ], $response->json('min'));
    }

    public function test_accented_names_are_preserved(): void
    {
        $path = $this->writeFixture('accents.csv', $this->csv(
            '2000;A;S;José Silva;yes',
            '2005;B;S;José Silva;yes',
        ));
        $this->bootAwardsFromFixture($path);

        $response = $this->getJson($this->endpoint());
        $response->assertOk();
        $this->assertSame('José Silva', $response->json('min.0.producer'));
    }

    public function test_out_of_order_csv_still_computes_correct_intervals(): void
    {
        $path = $this->writeFixture('out-of-order.csv', $this->csv(
            '2010;Later;S;Alice;yes',
            '2000;Earlier;S;Alice;yes',
        ));
        $this->bootAwardsFromFixture($path);

        $response = $this->getJson($this->endpoint());
        $response->assertOk();
        $this->assertSame([
            [
                'producer' => 'Alice',
                'interval' => 10,
                'previousWin' => 2000,
                'followingWin' => 2010,
            ],
        ], $response->json('min'));
    }

    public function test_no_consecutive_pairs_returns_empty_arrays(): void
    {
        $path = $this->writeFixture('no-pairs.csv', $this->csv(
            '2000;A;S;Alice;yes',
            '2001;B;S;Bob;',
        ));
        $this->bootAwardsFromFixture($path);

        $this->getJson($this->endpoint())->assertOk()->assertExactJson([
            'min' => [],
            'max' => [],
        ]);
    }

    public function test_winner_with_spaces_and_mixed_case_is_normalized(): void
    {
        $path = $this->writeFixture('winner-case.csv', $this->csv(
            '2000;A;S;Alice; Yes ',
            '2005;B;S;Alice;YES',
        ));
        $this->bootAwardsFromFixture($path);

        $response = $this->getJson($this->endpoint());
        $response->assertOk();
        $this->assertSame(5, $response->json('min.0.interval'));
    }
}
