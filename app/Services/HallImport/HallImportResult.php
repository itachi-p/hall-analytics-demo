<?php

namespace App\Services\HallImport;

/** HallImportService::importFromArray() の取込結果。 */
final readonly class HallImportResult
{
    /** @param list<array{label: string, reason: string}> $errors */
    public function __construct(
        public int $importedCount,
        public int $skippedCount,
        public int $errorCount,
        public array $errors,
    ) {
    }
}
