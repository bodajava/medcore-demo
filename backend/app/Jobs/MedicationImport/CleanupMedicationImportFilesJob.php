<?php

declare(strict_types=1);

namespace App\Jobs\MedicationImport;

use App\Services\MedicationImport\MedicationImportService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class CleanupMedicationImportFilesJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public int $timeout = 900;

    public function __construct()
    {
        $this->queue = 'medication-imports';
    }

    public function handle(MedicationImportService $service): void
    {
        $service->cleanupExpired((int) config('medication_import.retention_days'));
    }
}
