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

class CancelMedicationImportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public int $timeout = 300;

    public function __construct(public readonly int $importJobId)
    {
        $this->queue = 'medication-imports';
    }

    public function handle(MedicationImportService $service): void
    {
        $job = MedicationImportJob::findOrFail($this->importJobId);

        if ($job->status->value !== 'cancelled') {
            return;
        }

        $service->cleanup($job, true);
    }
}
