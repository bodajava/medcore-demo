<?php

declare(strict_types=1);

namespace App\Jobs\MedicationImport;

use App\Models\MedicationImportJob;
use App\Services\MedicationImport\MedicationImportService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ProcessMedicationImportChunkJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $backoff = 10;

    public int $timeout = 1800;

    public function __construct(
        public readonly int $importJobId,
        public readonly int $chunkNumber,
    ) {
        $this->queue = 'medication-imports';
    }

    public function handle(MedicationImportService $service): void
    {
        $job = MedicationImportJob::findOrFail($this->importJobId);

        if ($job->isTerminal() && $job->status->value !== 'processing') {
            return;
        }

        $service->processChunk($job, $this->chunkNumber);
    }
}
