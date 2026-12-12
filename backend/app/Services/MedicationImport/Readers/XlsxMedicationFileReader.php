<?php

declare(strict_types=1);

namespace App\Services\MedicationImport\Readers;

use App\Exceptions\Import\MedicationImportFileException;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Exception\IOException;
use OpenSpout\Common\Exception\OpenSpoutException;
use OpenSpout\Reader\XLSX\Options as XlsxOptions;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use ZipArchive;

class XlsxMedicationFileReader implements MedicationFileReader
{
    private ?XlsxReader $reader = null;

    private string $path = '';

    /**
     * @param  array{delimiter?: string, encoding?: string, sheet?: int}  $options
     */
    public function open(string $path, array $options = []): void
    {
        $this->close();

        $this->assertSafeWorkbook($path);

        $sheetIndex = (int) ($options['sheet'] ?? 0);

        try {
            $reader = new XlsxReader(new XlsxOptions(
                SHOULD_FORMAT_DATES: true,
                SHOULD_PRESERVE_EMPTY_ROWS: false,
            ));
            $reader->open($path);

            $sheetIterator = $reader->getSheetIterator();

            $selected = null;
            $index = 0;
            foreach ($sheetIterator as $sheet) {
                if ($index === $sheetIndex) {
                    $selected = $sheet;
                    break;
                }
                $index++;
            }

            if ($selected === null) {
                $reader->close();
                throw new MedicationImportFileException(
                    'Workbook does not contain the requested sheet (index '.$sheetIndex.').'
                );
            }

            $this->reader = $reader;
            $this->path = $path;
        } catch (MedicationImportFileException $exception) {
            throw $exception;
        } catch (IOException|OpenSpoutException|\Throwable $exception) {
            throw new MedicationImportFileException(
                'Unable to open XLSX file: '.$exception->getMessage(),
                previous: $exception,
            );
        }
    }

    public function readHeaderRow(): array
    {
        if ($this->reader === null) {
            throw new MedicationImportFileException('XLSX reader is not open.');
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

            return $header;
        } catch (\Throwable $exception) {
            throw new MedicationImportFileException(
                'Unable to read XLSX header: '.$exception->getMessage(),
                previous: $exception,
            );
        }
    }

    public function readDataRows(): iterable
    {
        if ($this->reader === null) {
            throw new MedicationImportFileException('XLSX reader is not open.');
        }

        $rowIterator = $this->reader->getSheetIterator()->current()->getRowIterator();
        $rowIterator->rewind();

        if ($rowIterator->valid()) {
            // Skip the header row.
            $rowIterator->next();
        }

        while ($rowIterator->valid()) {
            /** @var Row $row */
            $row = $rowIterator->current();

            $values = [];
            foreach ($row->toArray() as $value) {
                $values[] = $value === null ? '' : (string) $value;
            }

            yield $values;

            $rowIterator->next();
        }
    }

    public function close(): void
    {
        $this->reader?->close();
        $this->reader = null;
        $this->path = '';
    }

    /**
     * Inspect the workbook's zip central directory (without decompressing)
     * to reject zip bombs and pathological files before streaming.
     *
     * @throws MedicationImportFileException
     */
    private function assertSafeWorkbook(string $path): void
    {
        $maxDecompressed = (int) config('medication_import.xlsx.max_decompressed_bytes');

        $zip = new ZipArchive;
        $status = $zip->open($path);
        if ($status !== true) {
            throw new MedicationImportFileException(
                'File is not a valid XLSX workbook (zip open failed).'
            );
        }

        $total = 0;
        $entries = $zip->numFiles;
        for ($i = 0; $i < $entries; $i++) {
            $stat = $zip->statIndex($i);
            if ($stat === false) {
                continue;
            }

            // Guard against a single entry ballooning to the whole limit.
            if (isset($stat['size']) && $stat['size'] > $maxDecompressed) {
                $zip->close();
                throw new MedicationImportFileException(
                    'XLSX file rejected: a single entry exceeds the decompressed size limit.'
                );
            }

            $total += (int) ($stat['size'] ?? 0);
            if ($total > $maxDecompressed) {
                $zip->close();
                throw new MedicationImportFileException(
                    'XLSX file rejected: decompressed size exceeds the safety limit (possible zip bomb).'
                );
            }
        }

        $zip->close();

        if ($entries === 0) {
            throw new MedicationImportFileException('XLSX file rejected: empty archive.');
        }
    }
}
