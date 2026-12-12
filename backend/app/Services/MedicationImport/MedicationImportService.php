<?php

declare(strict_types=1);

namespace App\Services\MedicationImport;

use App\Enums\MedicationDuplicatePolicy;
use App\Enums\MedicationImportMode;
use App\Enums\MedicationImportStatus;
use App\Exceptions\Import\MedicationImportException;
use App\Exceptions\Import\MedicationImportTransitionException;
use App\Jobs\MedicationImport\CancelMedicationImportJob;
use App\Jobs\MedicationImport\FinalizeMedicationImportJob;
use App\Jobs\MedicationImport\ProcessMedicationImportChunkJob;
use App\Jobs\MedicationImport\ValidateMedicationImportJob;
use App\Models\MedicationCatalogItem;
use App\Models\MedicationCatalogSectorAssignment;
use App\Models\MedicationImportChunk;
use App\Models\MedicationImportError;
use App\Models\MedicationImportJob;
use App\Models\User;
use App\Services\MedicationImport\Readers\CsvMedicationFileReader;
use App\Services\MedicationImport\Readers\MedicationFileReader;
use App\Services\MedicationImport\Readers\XlsxMedicationFileReader;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Orchestrates the import lifecycle: upload validation, dry-run preparation,
 * chunked processing, finalization and cancellation. All heavy passes run
 * inside queued jobs on the medication-imports queue; the service is the
 * single source of truth for state transitions and writes.
 */
class MedicationImportService
{
    public function __construct(
        private readonly MedicationFileStorageService $storage,
        private readonly MedicationRowNormalizer $normalizer,
        private readonly MedicationRowValidator $validator,
        private readonly MedicationRowFingerprintService $fingerprints,
        private readonly MedicationImportClassifier $classifier,
    ) {}

    // ---------------------------------------------------------------------
    // Lifecycle
    // ---------------------------------------------------------------------

    /**
     * Store the uploaded file and create the import job (status: uploaded).
     * Validation is dispatched to the queue.
     *
     * @throws MedicationImportException
     */
    public function createJob(UploadedFile $file, User $user, int $companyId): MedicationImportJob
    {
        $stored = $this->storage->storeUploadedFile($file);

        $job = MedicationImportJob::create([
            'uuid' => (string) Str::uuid(),
            'company_id' => $companyId,
            'requested_by' => $user->id,
            'status' => MedicationImportStatus::Uploaded,
            'storage_disk' => $this->storage->disk(),
            'storage_path' => $stored['key'],
            'original_filename' => $stored['original_name'],
            'file_size' => $stored['size'],
            'file_checksum' => $stored['sha256'],
            'file_type' => mb_strtolower($file->getClientOriginalExtension()),
        ]);

        ValidateMedicationImportJob::dispatch($job->id);

        return $job;
    }

    /**
     * Quick structural validation: open the file, read the header, count
     * rows and capture a sample. Populates job options; leaves status at
     * uploaded (awaiting mapping).
     *
     * @throws MedicationImportException
     */
    public function validateFile(MedicationImportJob $job): void
    {
        $this->assertCanTransition($job, [MedicationImportStatus::Uploaded]);

        $job->status = MedicationImportStatus::Validating;
        $job->save();

        try {
            $tempPath = $this->storage->materialize($job->storage_path);

            try {
                $reader = $this->readerFor($job->file_type?->value ?? '');
                $reader->open($tempPath, $this->readerOptions($job));

                $header = $reader->readHeaderRow();
                $sample = [];
                $count = 0;

                foreach ($reader->readDataRows() as $values) {
                    $count++;
                    if (count($sample) < 10) {
                        $sample[] = $values;
                    }
                }

                $reader->close();

                if (count($header) === 0) {
                    throw new MedicationImportException('File is empty or has no header row.');
                }
            } finally {
                $this->storage->releaseLocalFile($tempPath);
            }

            $options = $job->options_json ?? [];
            $options['headers'] = $header;
            $options['sample'] = $sample;
            $options['total_rows'] = $count;
            $options['detected_columns'] = $this->detectColumns($header);

            $job->options_json = $options;
            $job->total_rows = $count;
            $job->status = MedicationImportStatus::Uploaded;
            $job->save();
        } catch (MedicationImportException $exception) {
            $this->fail($job, $exception->getErrorCode(), $exception->getMessage());

            throw $exception;
        } catch (\Throwable $exception) {
            $this->fail($job, 'MEDICATION_IMPORT_INVALID', $exception->getMessage());

            throw $exception;
        }
    }

    /**
     * Save the wizard mapping + import options. Callable while the job is
     * uploaded or ready (re-mapping before a new dry-run).
     *
     * @param  array<string, string>  $mapping
     * @param  array<string, mixed>  $options
     *
     * @throws MedicationImportTransitionException
     * @throws MedicationImportException
     */
    public function saveMapping(MedicationImportJob $job, array $mapping, array $options): void
    {
        if (! in_array($job->status, [MedicationImportStatus::Uploaded, MedicationImportStatus::Ready], true)) {
            throw new MedicationImportTransitionException('Mapping can only be saved while the job is awaiting mapping or ready.');
        }

        $mode = $options['mode'] ?? 'upsert';
        $policy = $options['duplicate_policy'] ?? 'skip';
        $sectors = array_values(array_unique($options['sectors'] ?? []));

        if (! in_array($mode, ['insert', 'update', 'upsert'], true)) {
            throw new MedicationImportException('Invalid import mode.');
        }

        if (! in_array($policy, ['skip', 'update', 'reject'], true)) {
            throw new MedicationImportException('Invalid duplicate policy.');
        }

        foreach ($sectors as $sector) {
            if (! in_array($sector, ['pharmacy', 'clinic', 'hospital'], true)) {
                throw new MedicationImportException("Invalid sector '{$sector}'.");
            }
        }

        $job->import_mode = $mode;
        $job->duplicate_policy = $policy;
        $job->mapping_json = $mapping;
        $job->options_json = array_merge($job->options_json ?? [], [
            'mode' => $mode,
            'duplicate_policy' => $policy,
            'sectors' => $sectors,
            'defaults' => $options['defaults'] ?? [],
            'chunk_size' => (int) config('medication_import.chunk_size'),
            'staging' => 'medication-imports/'.$job->uuid,
            'row_start' => max(1, (int) ($options['row_start'] ?? 1)),
        ]);
        $job->save();
    }

    /**
     * Prepare pass (dry run): stream the whole file once, normalize,
     * validate, fingerprint, classify against the database, stage valid
     * rows into NDJSON chunk files and record validation errors. Ends with
     * status: ready and a full dry-run summary. Dispatched as a queued job.
     *
     * @throws MedicationImportTransitionException
     * @throws MedicationImportException
     */
    public function prepare(MedicationImportJob $job): void
    {
        if (! in_array($job->status, [MedicationImportStatus::Uploaded, MedicationImportStatus::Ready], true)) {
            throw new MedicationImportTransitionException('Dry-run can only run while the job is uploaded or ready.');
        }

        if (empty($job->mapping_json)) {
            throw new MedicationImportException('Column mapping must be saved before running the dry-run.');
        }

        $job->status = MedicationImportStatus::Validating;
        $job->save();

        // Reset previous run artifacts so the prepare pass is idempotent.
        $this->resetRunArtifacts($job);

        $options = $job->options_json ?? [];
        $mode = MedicationImportMode::from($options['mode'] ?? 'upsert');
        $policy = MedicationDuplicatePolicy::from($options['duplicate_policy'] ?? 'skip');
        $defaults = $options['defaults'] ?? [];
        $chunkSize = max(100, (int) ($options['chunk_size'] ?? 5000));
        $rowStart = max(1, (int) ($options['row_start'] ?? 1));

        $summary = [
            'total_rows' => (int) $job->total_rows,
            'valid_rows' => 0,
            'invalid_rows' => 0,
            'new_rows' => 0,
            'update_rows' => 0,
            'duplicate_rows' => 0,
            'conflict_rows' => 0,
            'skipped_rows' => 0,
            'error_rows' => 0,
            'chunks' => 0,
            'started_at' => now()->toIso8601String(),
            'finished_at' => null,
            'duration_ms' => null,
        ];

        $timer = hrtime(true);

        try {
            $tempPath = $this->storage->materialize($job->storage_path);

            try {
                $reader = $this->readerFor($job->file_type?->value ?? '');
                $reader->open($tempPath, $this->readerOptions($job));

                $headers = $reader->readHeaderRow();
                $positions = $this->normalizer->positionsForHeaders($headers, $job->mapping_json ?? []);

                if ($positions === []) {
                    throw new MedicationImportException('None of the mapped columns were found in the file header.');
                }

                $buffer = [];
                $rowNumber = 1; // header is row 1
                $chunkIndex = 0;

                foreach ($reader->readDataRows() as $raw) {
                    $rowNumber++;

                    if ($rowNumber < $rowStart) {
                        continue;
                    }

                    $row = $this->normalizer->normalizeRow($raw, $positions, $defaults);

                    $rowErrors = $this->validator->validate($row);
                    if ($rowErrors !== []) {
                        $summary['invalid_rows']++;
                        $summary['error_rows']++;
                        $this->recordErrors($job, $rowNumber, null, $rowErrors);

                        continue;
                    }

                    $buffer[] = [
                        'row_number' => $rowNumber,
                        'fingerprint' => $this->fingerprints->forRow($row),
                        'row' => $row,
                    ];
                    $summary['valid_rows']++;

                    if (count($buffer) >= $chunkSize) {
                        $this->stageChunk($job, $buffer, ++$chunkIndex, $mode, $policy, $summary);
                        $buffer = [];
                    }
                }

                if ($buffer !== []) {
                    $this->stageChunk($job, $buffer, ++$chunkIndex, $mode, $policy, $summary);
                }

                $reader->close();
            } finally {
                $this->storage->releaseLocalFile($tempPath);
            }

            $summary['chunks'] = $chunkIndex;
            $summary['finished_at'] = now()->toIso8601String();
            $summary['duration_ms'] = (int) round((hrtime(true) - $timer) / 1_000_000);

            $job->dry_run_json = $summary;
            $job->status = MedicationImportStatus::Ready;
            $job->save();

            $this->syncJobTotals($job);
        } catch (MedicationImportException $exception) {
            $this->fail($job, $exception->getErrorCode(), $exception->getMessage());

            throw $exception;
        } catch (\Throwable $exception) {
            $this->fail($job, 'MEDICATION_IMPORT_INVALID', $exception->getMessage());

            throw $exception;
        }
    }

    /**
     * Confirm a ready dry-run: transition to queued and dispatch the first
     * chunk for processing.
     *
     * @throws MedicationImportTransitionException
     */
    public function confirm(MedicationImportJob $job): void
    {
        $this->assertCanTransition($job, [MedicationImportStatus::Ready]);

        $job->status = MedicationImportStatus::Queued;
        $job->started_at = now();
        $job->save();

        ProcessMedicationImportChunkJob::dispatch($job->id, 1);
    }

    /**
     * Process a single staged chunk. Returns true while more chunks remain,
     * false when the chain ends (a finalize job is dispatched instead).
     *
     * @throws MedicationImportTransitionException
     * @throws MedicationImportException
     */
    public function processChunk(MedicationImportJob $job, int $chunkNumber): bool
    {
        if ($job->status === MedicationImportStatus::Cancelled) {
            throw new MedicationImportTransitionException('Import job is cancelled.');
        }

        if ($job->status === MedicationImportStatus::Paused) {
            // Pause requested mid-chain: stop without dispatching further
            // chunks. The current chunk stays pending for resume.
            return false;
        }

        if ($job->status === MedicationImportStatus::Failed) {
            throw new MedicationImportTransitionException('Import job is failed; resume it before continuing.');
        }

        try {
            return $this->processChunkInternal($job, $chunkNumber);
        } catch (MedicationImportTransitionException $exception) {
            throw $exception;
        } catch (MedicationImportException $exception) {
            $this->fail($job, $exception->getErrorCode(), $exception->getMessage());

            throw $exception;
        } catch (\Throwable $exception) {
            $this->fail($job, 'MEDICATION_IMPORT_INVALID', $exception->getMessage());

            throw $exception;
        }
    }

    /**
     * Finalize a finished chain: compute exact totals, mark the job
     * completed (or completed_with_errors) and remove staging files.
     *
     * @throws MedicationImportTransitionException
     */
    public function finalize(MedicationImportJob $job): void
    {
        if (! in_array($job->status, [MedicationImportStatus::Processing, MedicationImportStatus::Queued], true)) {
            throw new MedicationImportTransitionException('Import job cannot be finalized in its current state.');
        }

        $this->syncJobTotals($job);

        $hasErrors = (int) $job->error_count > 0;

        $job->status = $hasErrors
            ? MedicationImportStatus::CompletedWithErrors
            : MedicationImportStatus::Completed;
        $job->completed_at = now();
        $job->save();

        $this->removeStaging($job);
    }

    /**
     * Pause a queued/processing import at the next chunk boundary.
     *
     * @throws MedicationImportTransitionException
     */
    public function pause(MedicationImportJob $job): void
    {
        $this->assertCanTransition($job, [MedicationImportStatus::Queued, MedicationImportStatus::Processing]);

        $job->status = MedicationImportStatus::Paused;
        $job->save();
    }

    /**
     * Resume a paused (or failed) import from the next unprocessed chunk.
     *
     * @throws MedicationImportTransitionException
     */
    public function resume(MedicationImportJob $job): void
    {
        $this->assertCanTransition($job, [MedicationImportStatus::Paused, MedicationImportStatus::Failed]);

        $next = MedicationImportChunk::where('import_job_id', $job->id)
            ->where('status', '!=', 'completed')
            ->orderBy('chunk_number')
            ->value('chunk_number');

        if ($next === null) {
            $job->status = MedicationImportStatus::Queued;
            $job->last_progress_at = now();
            $job->save();

            FinalizeMedicationImportJob::dispatch($job->id);

            return;
        }

        $job->status = MedicationImportStatus::Queued;
        $job->last_progress_at = now();
        $job->save();

        ProcessMedicationImportChunkJob::dispatch($job->id, (int) $next);
    }

    /**
     * Cancel a non-terminal import, remove staging and the stored object.
     *
     * @throws MedicationImportTransitionException
     */
    public function cancel(MedicationImportJob $job): void
    {
        $this->assertCanTransition($job, MedicationImportStatus::nonTerminal());

        $job->status = MedicationImportStatus::Cancelled;
        $job->cancelled_at = now();
        $job->save();

        CancelMedicationImportJob::dispatch($job->id);
    }

    /**
     * Cleanup used by the cancel job: staging files + object storage.
     */
    public function cleanup(MedicationImportJob $job, bool $deleteObject = true): void
    {
        $this->removeStaging($job);

        if ($deleteObject) {
            $this->storage->deleteObject($job->storage_path);
        }
    }

    /**
     * Remove staging + objects for terminal jobs older than retention days.
     */
    public function cleanupExpired(int $days): int
    {
        $cutoff = now()->subDays($days);

        $jobs = MedicationImportJob::whereIn('status', MedicationImportStatus::terminal())
            ->where(function ($query) use ($cutoff) {
                $query->whereNull('completed_at')->orWhere('completed_at', '<', $cutoff);
            })
            ->limit(500)
            ->get();

        foreach ($jobs as $job) {
            $this->cleanup($job, true);
        }

        return $jobs->count();
    }

    // ---------------------------------------------------------------------
    // Reporting
    // ---------------------------------------------------------------------

    /**
     * Live progress snapshot. Never fabricated: percentages derive from
     * persisted counters.
     *
     * @return array<string, mixed>
     */
    public function progress(MedicationImportJob $job): array
    {
        $total = max(1, (int) $job->total_rows);
        $processed = (int) $job->processed_rows;

        $rate = null;
        if ($job->started_at !== null) {
            $elapsed = $job->started_at->diffInSeconds(now(), true);
            if ($elapsed > 0 && $processed > 0) {
                $rate = round($processed / $elapsed, 1);
            }
        }

        return [
            'status' => $job->status->value,
            'percent' => min(100, round($processed / $total * 100, 2)),
            'processed_rows' => $processed,
            'total_rows' => $total,
            'inserted_rows' => (int) $job->inserted_rows,
            'updated_rows' => (int) $job->updated_rows,
            'skipped_rows' => (int) $job->skipped_rows,
            'error_rows' => (int) $job->error_count,
            'current_chunk' => (int) $job->current_chunk,
            'total_chunks' => (int) $job->chunk_count,
            'rows_per_second' => $rate,
            'started_at' => $job->started_at?->toIso8601String(),
            'last_progress_at' => $job->last_progress_at?->toIso8601String(),
            'dry_run' => $job->dry_run_json,
        ];
    }

    /**
     * Stream the error report as CSV (bounded memory, paginated reads).
     */
    public function errorReport(MedicationImportJob $job): StreamedResponse
    {
        return response()->streamDownload(function () use ($job): void {
            $output = fopen('php://output', 'wb');
            if ($output === false) {
                return;
            }

            fputcsv($output, ['row_number', 'column_name', 'error_code', 'error_message', 'row_fingerprint', 'raw_value_preview']);

            MedicationImportError::query()
                ->where('import_job_id', $job->id)
                ->orderBy('id')
                ->lazyById(500)
                ->each(function (MedicationImportError $error) use ($output): void {
                    fputcsv($output, [
                        $error->row_number,
                        $error->column_name,
                        $error->error_code,
                        $error->error_message,
                        $error->row_fingerprint,
                        $this->csvSafe($error->raw_value_preview),
                    ]);
                });

            fclose($output);
        }, 'medication-import-errors-'.$job->uuid.'.csv', ['Content-Type' => 'text/csv']);
    }

    /**
     * Neutralize spreadsheet formula injection (leading = + - @) in exported
     * cell values.
     */
    private function csvSafe(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return $value;
        }

        if (preg_match('/^[=+\-@]/', $value)) {
            return "'".$value;
        }

        return $value;
    }

    // ---------------------------------------------------------------------
    // Internal: prepare helpers
    // ---------------------------------------------------------------------

    /**
     * Stage one buffered chunk: classify against the database, write the
     * NDJSON staging file, create the chunk record and update the summary.
     *
     * @param  list<array{row_number: int, fingerprint: string, row: array<string, mixed>}>  $buffer
     * @param  array<string, int>  $summary
     */
    private function stageChunk(MedicationImportJob $job, array $buffer, int $chunkNumber, MedicationImportMode $mode, MedicationDuplicatePolicy $policy, array &$summary): void
    {
        [$existing, $owners] = $this->loadDatabaseMaps($buffer);

        $classified = $this->classifier->classify($buffer, $existing, $owners, $mode, $policy);

        $validRows = [];
        $rowRange = [PHP_INT_MAX, 0];

        foreach ($buffer as $index => $entry) {
            $action = $classified['actions'][$index]['action'];
            $code = $classified['actions'][$index]['code'];

            $rowRange[0] = min($rowRange[0], $entry['row_number']);
            $rowRange[1] = max($rowRange[1], $entry['row_number']);

            match ($action) {
                'insert' => $summary['new_rows']++,
                'update' => $summary['update_rows']++,
                'skip' => $this->countSkip($summary, $code),
                'error' => $summary['error_rows']++,
                default => null,
            };

            // Every validated row is staged — skips and rejections included —
            // so the processing pass can re-classify against live data and
            // report identical counters. Only validation-error rows (never
            // staged) are absent here.
            $validRows[] = [
                'row_number' => $entry['row_number'],
                'fingerprint' => $entry['fingerprint'],
                'row' => $entry['row'],
            ];
        }

        $path = $this->writeStagedChunk($job, $chunkNumber, $validRows);

        MedicationImportChunk::create([
            'import_job_id' => $job->id,
            'chunk_number' => $chunkNumber,
            'start_row' => $rowRange[0],
            'end_row' => $rowRange[1],
            'status' => 'pending',
        ]);
    }

    /**
     * @param  array<string, int>  $summary
     */
    private function countSkip(array &$summary, ?string $code): void
    {
        $summary['skipped_rows']++;

        if (str_starts_with((string) $code, 'DUPLICATE')) {
            $summary['duplicate_rows']++;
        } elseif (str_starts_with((string) $code, 'IDENTIFIER_CONFLICT')) {
            $summary['conflict_rows']++;
        }
    }

    // ---------------------------------------------------------------------
    // Internal: chunk processing helpers
    // ---------------------------------------------------------------------

    /**
     * @throws MedicationImportException
     */
    private function processChunkInternal(MedicationImportJob $job, int $chunkNumber): bool
    {
        $chunk = MedicationImportChunk::where('import_job_id', $job->id)
            ->where('chunk_number', $chunkNumber)
            ->first();

        if ($chunk === null) {
            throw new MedicationImportException("Chunk {$chunkNumber} does not exist for this import.");
        }

        // Idempotent re-entry: a chunk that already completed (e.g. queue
        // retry after finalization) is a no-op.
        if ($chunk->status === 'completed' && $chunk->processed_count > 0) {
            return $this->nextAction($job, $chunkNumber);
        }

        if ($job->status !== MedicationImportStatus::Processing) {
            $job->status = MedicationImportStatus::Processing;
            $job->save();
        }

        $chunk->status = 'processing';
        $chunk->started_at = now();
        $chunk->save();

        $options = $job->options_json ?? [];
        $mode = MedicationImportMode::from($options['mode'] ?? 'upsert');
        $policy = MedicationDuplicatePolicy::from($options['duplicate_policy'] ?? 'skip');
        $defaults = $options['defaults'] ?? [];
        $globalSectors = $options['sectors'] ?? [];

        $rows = $this->readStagedRows($this->stagingPath($job, $chunk->chunk_number));

        $result = $this->applyChunk($job, $chunk, $rows, $mode, $policy, $defaults, $globalSectors);

        $chunk->status = 'completed';
        $chunk->completed_at = now();
        $chunk->processed_count = $result['processed'];
        $chunk->inserted_count = $result['inserted'];
        $chunk->updated_count = $result['updated'];
        $chunk->skipped_count = $result['skipped'];
        $chunk->failed_count = $result['failed'];
        $chunk->save();

        $this->syncJobTotals($job);

        $job->current_chunk = $chunkNumber;
        $job->last_progress_at = now();
        $job->save();

        return $this->nextAction($job, $chunkNumber);
    }

    /**
     * Apply one chunk's staged rows to the catalog.
     *
     * @param  list<array{row_number: int, fingerprint: string, row: array<string, mixed>}>  $rows
     * @param  list<string>  $globalSectors
     * @return array{processed: int, inserted: int, updated: int, skipped: int, failed: int}
     */
    private function applyChunk(MedicationImportJob $job, MedicationImportChunk $chunk, array $rows, MedicationImportMode $mode, MedicationDuplicatePolicy $policy, array $defaults, array $globalSectors): array
    {
        // Idempotency: drop previously recorded errors only for the rows
        // this chunk will re-record. Rows that failed validation at dry-run
        // time are never staged, so their errors must survive the chunk
        // pass (the error export and job totals depend on them).
        $stagedRowNumbers = array_column($rows, 'row_number');
        if ($stagedRowNumbers !== []) {
            MedicationImportError::where('import_job_id', $job->id)
                ->whereIn('row_number', $stagedRowNumbers)
                ->delete();
        }

        $summary = ['processed' => 0, 'inserted' => 0, 'updated' => 0, 'skipped' => 0, 'failed' => 0];

        if ($rows === []) {
            return $summary;
        }

        [$existing, $owners] = $this->loadDatabaseMaps($rows);

        $classified = $this->classifier->classify($rows, $existing, $owners, $mode, $policy);

        $payload = [];
        $sectorMap = [];
        $errorRows = [];

        foreach ($rows as $index => $entry) {
            $summary['processed']++;

            $action = $classified['actions'][$index]['action'];
            $code = $classified['actions'][$index]['code'];
            $message = $classified['actions'][$index]['message'];

            match ($action) {
                'skip' => $summary['skipped']++,
                'error' => $summary['failed']++,
                default => null,
            };

            if ($action === 'error') {
                $errorRows[] = [
                    'import_job_id' => $job->id,
                    'row_number' => $entry['row_number'],
                    'column_name' => null,
                    'error_code' => (string) $code,
                    'error_message' => (string) $message,
                    'row_fingerprint' => $entry['fingerprint'],
                ];

                continue;
            }

            if ($action !== 'insert' && $action !== 'update') {
                continue;
            }

            $payload[] = $this->catalogColumns($entry['row'], $entry['fingerprint'], $defaults);
            if (! empty($entry['row']['sectors'])) {
                $sectorMap[$entry['fingerprint']] = $entry['row']['sectors'];
            }
        }

        if ($payload !== []) {
            $inserted = 0;
            $updated = 0;

            DB::transaction(function () use ($payload, $sectorMap, $globalSectors, &$inserted, &$updated): void {
                // Atomic insert-or-update keyed by fingerprint; identifier
                // conflicts were classified out before this point so the
                // ON DUPLICATE KEY branch can only match the same row.
                $before = MedicationCatalogItem::whereIn('row_fingerprint', array_column($payload, 'row_fingerprint'))->count();
                MedicationCatalogItem::upsert($payload, ['row_fingerprint'], $this->updateColumns());
                $after = MedicationCatalogItem::whereIn('row_fingerprint', array_column($payload, 'row_fingerprint'))->count();

                $inserted = max(0, $after - $before);
                $updated = count($payload) - $inserted;

                $this->applySectors($payload, $sectorMap, $globalSectors);
            });

            $summary['inserted'] += $inserted;
            $summary['updated'] += $updated;
        }

        if ($errorRows !== []) {
            MedicationImportError::insert($errorRows);
        }

        return $summary;
    }

    /**
     * @param  list<array<string, mixed>>  $payload
     * @param  array<string, list<string>>  $sectorMap  fingerprint => per-row sectors
     * @param  list<string>  $globalSectors
     */
    private function applySectors(array $payload, array $sectorMap, array $globalSectors): void
    {
        $fingerprints = array_column($payload, 'row_fingerprint');
        $items = MedicationCatalogItem::whereIn('row_fingerprint', $fingerprints)
            ->get(['id', 'row_fingerprint'])
            ->keyBy('row_fingerprint');

        $assignments = [];

        foreach ($payload as $row) {
            $item = $items[$row['row_fingerprint']] ?? null;
            if ($item === null) {
                continue;
            }

            $sectors = $sectorMap[$row['row_fingerprint']] ?? $globalSectors;
            $sectors = array_values(array_unique(array_filter($sectors)));

            foreach ($sectors as $sector) {
                if (! in_array($sector, ['pharmacy', 'clinic', 'hospital'], true)) {
                    continue;
                }
                $assignments[] = [
                    'catalog_item_id' => $item->id,
                    'sector_type' => $sector,
                ];
            }
        }

        if ($assignments !== []) {
            MedicationCatalogSectorAssignment::upsert(
                $assignments,
                ['catalog_item_id', 'sector_type'],
                ['sector_type'],
            );
        }
    }

    // ---------------------------------------------------------------------
    // Internal: maps & misc
    // ---------------------------------------------------------------------

    /**
     * @param  list<array{row_number: int, fingerprint: string, row: array<string, mixed>}>  $rows
     * @return array{array<string, array{id: int, gtin: string, barcode: string, source_code: string, registration_number: string, sku: string}>, array<string, string>}
     */
    private function loadDatabaseMaps(array $rows): array
    {
        $fingerprints = array_values(array_unique(array_column($rows, 'fingerprint')));
        $identifiers = $this->collectIdentifiers($rows);

        $existing = [];
        if ($fingerprints !== []) {
            foreach (MedicationCatalogItem::whereIn('row_fingerprint', $fingerprints)
                ->get(['id', 'row_fingerprint', 'gtin', 'barcode', 'source_code', 'registration_number', 'sku']) as $item) {
                $existing[$item->row_fingerprint] = $item->only(['id', 'gtin', 'barcode', 'source_code', 'registration_number', 'sku']);
            }
        }

        $owners = [];
        if ($identifiers !== []) {
            $query = MedicationCatalogItem::query();
            foreach (['gtin', 'barcode', 'source_code', 'registration_number', 'sku'] as $field) {
                $values = $identifiers[$field] ?? [];
                if ($values !== []) {
                    $query->orWhereIn($field, $values);
                }
            }

            foreach ($query->get(['id', 'row_fingerprint', 'gtin', 'barcode', 'source_code', 'registration_number', 'sku']) as $item) {
                foreach (['gtin', 'barcode', 'source_code', 'registration_number', 'sku'] as $field) {
                    if ($item->{$field} !== null && $item->{$field} !== '') {
                        $owners[$field.':'.$item->{$field}] = $item->row_fingerprint;
                    }
                }
            }
        }

        return [$existing, $owners];
    }

    /**
     * @param  list<array{row_number: int, fingerprint: string, row: array<string, mixed>}>  $rows
     * @return array<string, list<string>>
     */
    private function collectIdentifiers(array $rows): array
    {
        $identifiers = ['gtin' => [], 'barcode' => [], 'source_code' => [], 'registration_number' => [], 'sku' => []];

        foreach ($rows as $entry) {
            foreach (array_keys($identifiers) as $field) {
                $value = trim((string) ($entry['row'][$field] ?? ''));
                if ($value !== '') {
                    $identifiers[$field][] = $value;
                }
            }
        }

        foreach ($identifiers as $field => $values) {
            $identifiers[$field] = array_values(array_unique($values));
        }

        return $identifiers;
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function catalogColumns(array $row, string $fingerprint, array $defaults): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'row_fingerprint' => $fingerprint,
            'source_name' => 'manual-import',
            'source_code' => $this->value($row, 'source_code', $defaults),
            'registration_number' => $this->value($row, 'registration_number', $defaults),
            'gtin' => $this->value($row, 'gtin', $defaults),
            'barcode' => $this->value($row, 'barcode', $defaults),
            'sku' => $this->value($row, 'sku', $defaults),
            'generic_name' => $this->value($row, 'generic_name', $defaults, ''),
            'brand_name' => $this->value($row, 'brand_name', $defaults, ''),
            'name_ar' => $this->value($row, 'name_ar', $defaults, ''),
            'scientific_name' => $this->value($row, 'scientific_name', $defaults),
            'active_ingredient' => $this->value($row, 'active_ingredient', $defaults),
            'dosage_form' => $this->value($row, 'dosage_form', $defaults),
            'strength_value' => $this->nullableDecimal($this->value($row, 'strength_value', $defaults)),
            'strength_unit' => $this->value($row, 'strength_unit', $defaults),
            'route' => $this->value($row, 'route', $defaults),
            'package_size' => $this->nullableDecimal($this->value($row, 'package_size', $defaults)),
            'package_unit' => $this->value($row, 'package_unit', $defaults),
            'manufacturer' => $this->value($row, 'manufacturer', $defaults),
            'country_of_origin' => $this->value($row, 'country_of_origin', $defaults),
            'atc_code' => $this->value($row, 'atc_code', $defaults),
            'controlled_substance' => (bool) ($row['controlled_substance'] ?? $defaults['controlled_substance'] ?? false),
            'requires_prescription' => (bool) ($row['requires_prescription'] ?? $defaults['requires_prescription'] ?? false),
            'cold_chain' => (bool) ($row['cold_chain'] ?? $defaults['cold_chain'] ?? false),
            'status' => $this->value($row, 'status', $defaults, 'active'),
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  array<string, mixed>  $defaults
     */
    private function value(array $row, string $field, array $defaults, mixed $fallback = null): mixed
    {
        $value = $row[$field] ?? $defaults[$field] ?? $fallback;

        return $value === '' ? $fallback : $value;
    }

    private function nullableDecimal(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (string) (float) $value;
    }

    /**
     * @return list<string>
     */
    private function updateColumns(): array
    {
        return [
            'source_code', 'registration_number', 'gtin', 'barcode', 'sku',
            'generic_name', 'brand_name', 'name_ar', 'scientific_name',
            'active_ingredient', 'dosage_form', 'strength_value', 'strength_unit',
            'route', 'package_size', 'package_unit', 'manufacturer',
            'country_of_origin', 'atc_code', 'controlled_substance',
            'requires_prescription', 'cold_chain', 'status',
        ];
    }

    // ---------------------------------------------------------------------
    // Staging
    // ---------------------------------------------------------------------

    private function stagingPath(MedicationImportJob $job, int $chunkNumber): string
    {
        $staging = $job->options_json['staging'] ?? 'medication-imports/'.$job->uuid;

        return $staging.'/chunk_'.str_pad((string) $chunkNumber, 6, '0', STR_PAD_LEFT).'.ndjson';
    }

    /**
     * @param  list<array{row_number: int, fingerprint: string, row: array<string, mixed>}>  $rows
     */
    private function writeStagedChunk(MedicationImportJob $job, int $chunkNumber, array $rows): string
    {
        $path = $this->stagingPath($job, $chunkNumber);
        $disk = app('filesystem')->disk((string) config('medication_import.staging_disk'));

        $stream = fopen('php://temp', 'wb');

        try {
            foreach ($rows as $row) {
                fwrite($stream, json_encode($row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES).PHP_EOL);
            }

            rewind($stream);
            $disk->put($path, $stream);
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
        }

        return $path;
    }

    /**
     * @return list<array{row_number: int, fingerprint: string, row: array<string, mixed>}>
     *
     * @throws MedicationImportException
     */
    private function readStagedRows(string $path): array
    {
        $disk = app('filesystem')->disk((string) config('medication_import.staging_disk'));

        if (! $disk->exists($path)) {
            throw new MedicationImportException("Staged chunk file '{$path}' is missing.");
        }

        $rows = [];
        $handle = $disk->readStream($path);

        if (! is_resource($handle)) {
            throw new MedicationImportException("Unable to read staged chunk file '{$path}'.");
        }

        try {
            while (($line = fgets($handle)) !== false) {
                $line = trim($line);
                if ($line === '') {
                    continue;
                }

                $decoded = json_decode($line, true, 512, JSON_THROW_ON_ERROR);
                $rows[] = [
                    'row_number' => (int) $decoded['row_number'],
                    'fingerprint' => (string) $decoded['fingerprint'],
                    'row' => $decoded['row'],
                ];
            }
        } finally {
            fclose($handle);
        }

        return $rows;
    }

    private function removeStaging(MedicationImportJob $job): void
    {
        $staging = $job->options_json['staging'] ?? 'medication-imports/'.$job->uuid;
        $disk = app('filesystem')->disk((string) config('medication_import.staging_disk'));

        try {
            $disk->deleteDirectory($staging);
        } catch (\Throwable) {
            // Best-effort cleanup.
        }
    }

    // ---------------------------------------------------------------------
    // Errors
    // ---------------------------------------------------------------------

    /**
     * @param  list<array{field: string, code: string, message: string}>  $errors
     */
    private function recordErrors(MedicationImportJob $job, int $rowNumber, ?string $rawValue, array $errors): void
    {
        $rows = [];
        foreach ($errors as $error) {
            $rows[] = [
                'import_job_id' => $job->id,
                'row_number' => $rowNumber,
                'column_name' => $error['field'],
                'error_code' => $error['code'],
                'error_message' => $error['message'],
                'raw_value_preview' => $rawValue !== null ? mb_substr($rawValue, 0, 200) : null,
            ];
        }

        MedicationImportError::insert($rows);
    }

    // ---------------------------------------------------------------------
    // State helpers
    // ---------------------------------------------------------------------

    private function syncJobTotals(MedicationImportJob $job): void
    {
        $totals = MedicationImportChunk::where('import_job_id', $job->id)
            ->where('status', 'completed')
            ->selectRaw('COALESCE(SUM(processed_count),0) AS processed')
            ->selectRaw('COALESCE(SUM(inserted_count),0) AS inserted')
            ->selectRaw('COALESCE(SUM(updated_count),0) AS updated')
            ->selectRaw('COALESCE(SUM(skipped_count),0) AS skipped')
            ->selectRaw('COALESCE(SUM(failed_count),0) AS failed')
            ->first();

        $job->processed_rows = (int) $totals->processed;
        $job->inserted_rows = (int) $totals->inserted;
        $job->updated_rows = (int) $totals->updated;
        $job->skipped_rows = (int) $totals->skipped;
        $job->failed_rows = (int) $totals->failed;
        $job->error_count = MedicationImportError::where('import_job_id', $job->id)->count();
        $job->chunk_count = MedicationImportChunk::where('import_job_id', $job->id)->count();
        $job->save();
    }

    /**
     * @param  list<MedicationImportStatus>  $allowed
     *
     * @throws MedicationImportTransitionException
     */
    private function assertCanTransition(MedicationImportJob $job, array $allowed): void
    {
        if (! in_array($job->status, $allowed, true)) {
            throw new MedicationImportTransitionException(
                'Import job cannot transition from "'.$job->status->value.'" to the requested state.'
            );
        }
    }

    private function fail(MedicationImportJob $job, string $code, string $message): void
    {
        $job->status = MedicationImportStatus::Failed;
        $job->failure_code = $code;
        $job->sanitized_failure_message = mb_substr($message, 0, 1000);
        $job->save();
    }

    private function nextAction(MedicationImportJob $job, int $chunkNumber): bool
    {
        $next = MedicationImportChunk::where('import_job_id', $job->id)
            ->where('chunk_number', '>', $chunkNumber)
            ->where('status', '!=', 'completed')
            ->orderBy('chunk_number')
            ->value('chunk_number');

        if ($next !== null) {
            if ($job->status === MedicationImportStatus::Processing) {
                ProcessMedicationImportChunkJob::dispatch($job->id, (int) $next);
            }

            return true;
        }

        if ($job->status === MedicationImportStatus::Processing) {
            FinalizeMedicationImportJob::dispatch($job->id);
        }

        return false;
    }

    private function resetRunArtifacts(MedicationImportJob $job): void
    {
        MedicationImportError::where('import_job_id', $job->id)->delete();
        MedicationImportChunk::where('import_job_id', $job->id)->delete();
        $this->removeStaging($job);

        $job->processed_rows = 0;
        $job->inserted_rows = 0;
        $job->updated_rows = 0;
        $job->skipped_rows = 0;
        $job->failed_rows = 0;
        $job->error_count = 0;
        $job->chunk_count = 0;
        $job->current_chunk = 0;
        $job->dry_run_json = null;
        $job->save();
    }

    private function readerFor(string $fileType): MedicationFileReader
    {
        return $fileType === 'xlsx'
            ? new XlsxMedicationFileReader
            : new CsvMedicationFileReader;
    }

    /**
     * @return array<string, mixed>
     */
    private function readerOptions(MedicationImportJob $job): array
    {
        $csvDefaults = config('medication_import.csv');

        return [
            'delimiter' => $job->options_json['delimiter'] ?? $csvDefaults['delimiter'],
            'encoding' => $job->options_json['encoding'] ?? $csvDefaults['encoding'],
        ];
    }

    /**
     * Detect which canonical fields are likely present in the header using
     * the alias table (used by the wizard for pre-mapping).
     *
     * @param  list<string>  $headers
     * @return array<string, string>
     */
    private function detectColumns(array $headers): array
    {
        $detected = [];
        $aliases = MedicationRowNormalizer::aliases();

        foreach ($headers as $header) {
            $normalized = mb_strtolower(trim((string) $header));

            foreach ($aliases as $field => $candidates) {
                foreach ($candidates as $candidate) {
                    if ($normalized === mb_strtolower($candidate)) {
                        $detected[$field] = (string) $header;
                        break;
                    }
                }
            }
        }

        return $detected;
    }
}
