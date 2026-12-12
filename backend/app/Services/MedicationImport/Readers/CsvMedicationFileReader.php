<?php

declare(strict_types=1);

namespace App\Services\MedicationImport\Readers;

use App\Exceptions\Import\MedicationImportFileException;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Exception\IOException;
use OpenSpout\Common\Exception\OpenSpoutException;
use OpenSpout\Reader\CSV\Options as CsvOptions;
use OpenSpout\Reader\CSV\Reader as CsvReader;

class CsvMedicationFileReader implements MedicationFileReader
{
    private ?CsvReader $reader = null;

    private ?\Iterator $dataIterator = null;

    private bool $firstDataRow = true;

    private string $defaultDelimiter = ',';

    /**
     * @param  array{delimiter?: string, encoding?: string, sheet?: int}  $options
     */
    public function open(string $path, array $options = []): void
    {
        $this->close();

        $delimiter = $options['delimiter'] ?? $this->defaultDelimiter;
        $encoding = $options['encoding'] ?? 'UTF-8';

        try {
            $reader = new CsvReader(new CsvOptions(
                FIELD_DELIMITER: $delimiter,
                ENCODING: $encoding,
            ));
            $reader->open($path);

            $sheetIterator = $reader->getSheetIterator();
            if (! $sheetIterator->valid()) {
                $reader->close();
                throw new MedicationImportFileException('CSV file contains no data.');
            }

            $this->reader = $reader;
            $this->firstDataRow = true;
        } catch (MedicationImportFileException $exception) {
            throw $exception;
        } catch (IOException|OpenSpoutException|\Throwable $exception) {
            throw new MedicationImportFileException(
                'Unable to open CSV file: '.$exception->getMessage(),
                previous: $exception,
            );
        }
    }

    public function readHeaderRow(): array
    {
        if ($this->reader === null) {
            throw new MedicationImportFileException('CSV reader is not open.');
        }

        try {
            $rowIterator = $this->reader->getSheetIterator()->current()->getRowIterator();
            $rowIterator->rewind();

            $header = [];
            if ($rowIterator->valid()) {
                /** @var Row $row */
                $row = $rowIterator->current();
                foreach ($row->toArray() as $value) {
                    $header[] = $value === null ? '' : (string) $value;
                }
            }

            return $this->stripUtf8Bom($header);
        } catch (\Throwable $exception) {
            throw new MedicationImportFileException(
                'Unable to read CSV header: '.$exception->getMessage(),
                previous: $exception,
            );
        }
    }

    public function readDataRows(): iterable
    {
        if ($this->reader === null) {
            throw new MedicationImportFileException('CSV reader is not open.');
        }

        // Re-read from the start on every call: callers that need to consume
        // the stream in multiple passes must reopen the file instead.
        $rowIterator = $this->reader->getSheetIterator()->current()->getRowIterator();
        $rowIterator->rewind();

        if ($this->firstDataRow && $rowIterator->valid()) {
            // Skip the header row.
            $rowIterator->next();
        }
        $this->firstDataRow = false;

        while ($rowIterator->valid()) {
            /** @var Row $row */
            $row = $rowIterator->current();

            $values = [];
            foreach ($row->toArray() as $value) {
                $values[] = $value === null ? '' : (string) $value;
            }

            yield $this->stripUtf8Bom($values);

            $rowIterator->next();
        }
    }

    public function close(): void
    {
        $this->reader?->close();
        $this->reader = null;
        $this->dataIterator = null;
    }

    /**
     * @param  list<string>  $values
     * @return list<string>
     */
    private function stripUtf8Bom(array $values): array
    {
        if ($values === []) {
            return $values;
        }

        if (str_starts_with($values[0], "\xEF\xBB\xBF")) {
            $values[0] = substr($values[0], 3);
        }

        return $values;
    }
}
