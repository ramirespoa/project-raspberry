<?php

declare(strict_types=1);

namespace App\Infrastructure\Import;

final class CsvMovieReader
{
    private const EXPECTED_HEADER = ['year', 'title', 'studios', 'producers', 'winner'];

    /**
     * @return list<MovieRecord>
     */
    public function read(string $path): array
    {
        $this->assertSafeReadableFile($path);

        $handle = fopen($path, 'rb');
        if ($handle === false) {
            throw CsvImportException::forFile("unable to open file at {$path}");
        }

        try {
            $header = fgetcsv($handle, 0, ';', '"', '\\');
            if ($header === false) {
                throw CsvImportException::forFile('missing header row');
            }

            $header = array_map(fn (mixed $column): string => $this->normalizeHeaderCell((string) $column), $header);
            if ($header !== self::EXPECTED_HEADER) {
                throw CsvImportException::forFile(
                    'invalid header; expected year;title;studios;producers;winner'
                );
            }

            $records = [];
            $lineNumber = 1;
            $maxRows = (int) config('awards.max_rows');

            while (($row = fgetcsv($handle, 0, ';', '"', '\\')) !== false) {
                $lineNumber++;

                if ($this->isEmptyRow($row)) {
                    continue;
                }

                if (count($records) >= $maxRows) {
                    throw CsvImportException::forLine($lineNumber, "exceeded maximum of {$maxRows} data rows");
                }

                $records[] = $this->mapRow($row, $lineNumber);
            }

            return $records;
        } finally {
            fclose($handle);
        }
    }

    /**
     * @param  list<string|null>  $row
     */
    private function mapRow(array $row, int $lineNumber): MovieRecord
    {
        if (count($row) < 5) {
            throw CsvImportException::forLine($lineNumber, 'expected 5 columns');
        }

        $yearRaw = trim((string) ($row[0] ?? ''));
        $title = trim((string) ($row[1] ?? ''));
        $studios = trim((string) ($row[2] ?? ''));
        $producersField = (string) ($row[3] ?? '');
        $winnerRaw = trim((string) ($row[4] ?? ''));

        if ($yearRaw === '' || ! ctype_digit($yearRaw)) {
            throw CsvImportException::forLine($lineNumber, 'year must be an integer');
        }

        $year = (int) $yearRaw;
        $yearMin = (int) config('awards.year_min');
        $yearMax = (int) config('awards.year_max');
        if ($year < $yearMin || $year > $yearMax) {
            throw CsvImportException::forLine($lineNumber, "year out of range {$yearMin}-{$yearMax}");
        }

        $maxTitle = (int) config('awards.max_title_length');
        if ($title === '') {
            throw CsvImportException::forLine($lineNumber, 'title is required');
        }
        if (mb_strlen($title) > $maxTitle) {
            throw CsvImportException::forLine($lineNumber, "title exceeds {$maxTitle} characters");
        }
        if (! mb_check_encoding($title, 'UTF-8')) {
            throw CsvImportException::forLine($lineNumber, 'title is not valid UTF-8');
        }

        $maxProducersField = (int) config('awards.max_producers_field_length');
        if (mb_strlen($producersField) > $maxProducersField) {
            throw CsvImportException::forLine($lineNumber, "producers field exceeds {$maxProducersField} characters");
        }

        $producers = $this->splitProducers($producersField, $lineNumber);
        if ($producers === []) {
            throw CsvImportException::forLine($lineNumber, 'at least one producer is required');
        }

        $winner = $this->parseWinner($winnerRaw, $lineNumber);

        return new MovieRecord(
            lineNumber: $lineNumber,
            year: $year,
            title: $title,
            studios: $studios,
            producers: $producers,
            winner: $winner,
        );
    }

    /**
     * @return list<string>
     */
    public function splitProducers(string $producersField, int $lineNumber = 0): array
    {
        // Comma and the word "and" are independent separators. After a comma,
        // a leftover leading "and " (from ", and Name") must also be stripped.
        $parts = preg_split('/\s*,\s*|\s+and\s+/i', $producersField) ?: [];
        $maxNameLength = (int) config('awards.max_producer_name_length');
        $maxPerMovie = (int) config('awards.max_producers_per_movie');

        $normalized = [];
        $seen = [];

        foreach ($parts as $part) {
            $name = trim((string) $part);
            $name = preg_replace('/^and\s+/i', '', $name) ?? $name;
            $name = preg_replace('/\s+/u', ' ', trim($name)) ?? '';
            if ($name === '') {
                continue;
            }

            if (! mb_check_encoding($name, 'UTF-8')) {
                throw CsvImportException::forLine($lineNumber, 'producer name is not valid UTF-8');
            }

            if (preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', $name) === 1) {
                throw CsvImportException::forLine($lineNumber, 'producer name contains control characters');
            }

            if (mb_strlen($name) > $maxNameLength) {
                throw CsvImportException::forLine($lineNumber, "producer name exceeds {$maxNameLength} characters");
            }

            $key = mb_strtolower($name, 'UTF-8');
            if (isset($seen[$key])) {
                continue;
            }

            $seen[$key] = true;
            $normalized[] = $name;
        }

        if (count($normalized) > $maxPerMovie) {
            throw CsvImportException::forLine($lineNumber, "exceeded maximum of {$maxPerMovie} producers per movie");
        }

        return $normalized;
    }

    public function normalizeProducerKey(string $name): string
    {
        $collapsed = preg_replace('/\s+/u', ' ', trim($name)) ?? '';

        return mb_strtolower($collapsed, 'UTF-8');
    }

    private function parseWinner(string $winnerRaw, int $lineNumber): bool
    {
        // Official dataset uses empty string for non-winners; treat as "no".
        if ($winnerRaw === '') {
            return false;
        }

        $value = mb_strtolower($winnerRaw, 'UTF-8');
        if ($value === 'yes') {
            return true;
        }
        if ($value === 'no') {
            return false;
        }

        throw CsvImportException::forLine($lineNumber, 'winner must be yes, no, or empty');
    }

    private function normalizeHeaderCell(string $column): string
    {
        $column = preg_replace('/^\xEF\xBB\xBF/', '', $column) ?? $column;

        return mb_strtolower(trim($column), 'UTF-8');
    }

    /**
     * @param  list<string|null>  $row
     */
    private function isEmptyRow(array $row): bool
    {
        foreach ($row as $cell) {
            if (trim((string) $cell) !== '') {
                return false;
            }
        }

        return true;
    }

    private function assertSafeReadableFile(string $path): void
    {
        $maxBytes = (int) config('awards.max_file_bytes');

        if (! is_file($path)) {
            throw CsvImportException::forFile("file not found at {$path}");
        }

        if (! is_readable($path)) {
            throw CsvImportException::forFile("file is not readable at {$path}");
        }

        $realPath = realpath($path);
        $storageRoot = realpath(storage_path('app'));
        if ($realPath === false || $storageRoot === false || ! str_starts_with($realPath, $storageRoot)) {
            throw CsvImportException::forFile('CSV path must resolve inside storage/app');
        }

        if (is_link($path)) {
            $linkTarget = realpath($path);
            if ($linkTarget === false || ! str_starts_with($linkTarget, $storageRoot)) {
                throw CsvImportException::forFile('CSV symlink escapes storage/app');
            }
        }

        $size = filesize($realPath);
        if ($size === false) {
            throw CsvImportException::forFile('unable to determine file size');
        }
        if ($size > $maxBytes) {
            throw CsvImportException::forFile("file exceeds maximum size of {$maxBytes} bytes");
        }
    }
}
