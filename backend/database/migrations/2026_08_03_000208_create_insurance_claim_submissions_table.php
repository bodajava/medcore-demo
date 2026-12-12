<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Immutable claim submission attempt history. Rows are append-only;
     * no update or delete paths exist in the domain.
     */
    public function up(): void
    {
        Schema::create('insurance_claim_submissions', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('insurance_claim_id')->constrained('insurance_claims')->cascadeOnDelete();
            $table->unsignedInteger('attempt_number');
            $table->timestamp('submitted_at');
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('submission_channel', 20)->default('manual');
            $table->string('payload_checksum', 64);
            $table->string('document_path', 255)->nullable();
            $table->string('response_status', 30)->nullable();
            $table->string('response_code', 50)->nullable();
            $table->timestamp('response_received_at')->nullable();
            $table->timestamps();

            $table->unique(['insurance_claim_id', 'attempt_number'], 'claim_submissions_claim_attempt_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('insurance_claim_submissions');
    }
};
