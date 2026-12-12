<?php

declare(strict_types=1);

namespace App\Services\MedicationImport\Readers;

use App\Exceptions\Import\MedicationImportFileException;

/**
 * Streaming reader for medication import files. Implementations must not
 * load the whole file into memory; they yield rows one at a time.
 */
interface MedicationFileReader
{
    /**
     * Open the file at the given path.
     *
     * @param  array{delimiter?: string, encoding?: string, sheet?: int}  $options
     *
     * @throws MedicationImportFileException
     */
    public function open(string $path, array $options = []): void;

    /**
     * Read the first row of the file (the header row) as a zero-indexed
     * list of raw string values.
     *
     * @return list<string>
     */
    public function readHeaderRow(): array;

    /**
     * Yield every data row as a zero-indexed list of raw string values.
     *
     * @return iterable<list<string>>
     */
    public function readDataRows(): iterable;

    /**
     * Release all resources held by the reader. Safe to call multiple times.
     */
    public function close(): void;
}
