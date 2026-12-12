<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('medication_import_errors', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->foreignId('import_job_id')->constrained('medication_import_jobs')->cascadeOnDelete();
            $table->unsignedBigInteger('row_number');
            $table->string('column_name', 100)->nullable();
            $table->string('error_code', 100);
            $table->string('error_message', 1000);
            $table->string('row_fingerprint', 64)->nullable();
            $table->string('raw_value_preview', 200)->nullable();
            $table->timestamps();

            $table->index(['import_job_id', 'row_number']);
            $table->index(['import_job_id', 'error_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('medication_import_errors');
    }
};
