<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('medication_import_jobs', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->uuid('uuid')->unique();
            $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->foreignId('requested_by')->constrained('users')->cascadeOnDelete();
            $table->string('original_filename', 255);
            $table->string('storage_disk', 50)->default('s3');
            $table->string('storage_path', 500);
            $table->string('file_type', 10);
            $table->unsignedBigInteger('file_size');
            $table->char('file_checksum', 64);
            $table->string('import_mode', 10)->default('upsert');
            $table->string('duplicate_policy', 10)->default('skip');
            $table->string('status', 25)->default('uploaded');
            $table->unsignedBigInteger('total_rows')->nullable();
            $table->unsignedBigInteger('processed_rows')->default(0);
            $table->unsignedBigInteger('inserted_rows')->default(0);
            $table->unsignedBigInteger('updated_rows')->default(0);
            $table->unsignedBigInteger('skipped_rows')->default(0);
            $table->unsignedBigInteger('duplicate_rows')->default(0);
            $table->unsignedBigInteger('failed_rows')->default(0);
            $table->unsignedBigInteger('error_count')->default(0);
            $table->unsignedBigInteger('chunk_count')->default(0);
            $table->unsignedBigInteger('current_chunk')->default(0);
            $table->unsignedBigInteger('last_processed_row')->default(0);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('last_progress_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('failure_code', 100)->nullable();
            $table->string('sanitized_failure_message', 1000)->nullable();
            $table->json('mapping_json')->nullable();
            $table->json('options_json')->nullable();
            $table->json('dry_run_json')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'status']);
            $table->index(['requested_by', 'status']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('medication_import_jobs');
    }
};
