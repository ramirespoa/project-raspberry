<?php

declare(strict_types=1);

namespace App\Infrastructure\Import;

use RuntimeException;

final class CsvImportException extends RuntimeException
{
    public static function forLine(int $lineNumber, string $reason): self
    {
        return new self("CSV import failed at line {$lineNumber}: {$reason}");
    }

    public static function forFile(string $reason): self
    {
        return new self("CSV import failed: {$reason}");
    }
}
