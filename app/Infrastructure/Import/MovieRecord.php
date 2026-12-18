<?php

declare(strict_types=1);

namespace App\Infrastructure\Import;

final readonly class MovieRecord
{
    /**
     * @param  list<string>  $producers
     */
    public function __construct(
        public int $lineNumber,
        public int $year,
        public string $title,
        public string $studios,
        public array $producers,
        public bool $winner,
    ) {}
}
