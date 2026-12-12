<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('medication_import_chunks', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->foreignId('import_job_id')->constrained('medication_import_jobs')->cascadeOnDelete();
            $table->unsignedBigInteger('chunk_number');
            $table->unsignedBigInteger('start_row');
            $table->unsignedBigInteger('end_row');
            $table->string('status', 20)->default('pending');
            $table->unsignedBigInteger('processed_count')->default(0);
            $table->unsignedBigInteger('inserted_count')->default(0);
            $table->unsignedBigInteger('updated_count')->default(0);
            $table->unsignedBigInteger('skipped_count')->default(0);
            $table->unsignedBigInteger('failed_count')->default(0);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->unsignedTinyInteger('retry_count')->default(0);
            $table->string('failure_code', 100)->nullable();
            $table->timestamps();

            $table->unique(['import_job_id', 'chunk_number']);
            $table->index(['import_job_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('medication_import_chunks');
    }
};
