<?php

use App\Jobs\MedicationImport\CleanupMedicationImportFilesJob;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Purge expired import files (staging + object storage) for terminal jobs.
Schedule::job(new CleanupMedicationImportFilesJob)->dailyAt('03:17');
