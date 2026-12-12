<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('insurance_claim_lines', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('insurance_claim_id')->constrained('insurance_claims')->cascadeOnDelete();
            $table->foreignId('invoice_item_id')->nullable()->constrained('invoice_items')->nullOnDelete();
            $table->foreignId('encounter_diagnosis_id')->nullable()->constrained('encounter_diagnoses')->nullOnDelete();
            $table->foreignId('encounter_procedure_id')->nullable()->constrained('encounter_procedures')->nullOnDelete();
            $table->string('service_code', 50);
            $table->string('description', 255);
            $table->decimal('quantity', 10, 3)->default(1);
            $table->decimal('unit_price', 14, 2);
            $table->decimal('claimed_amount', 14, 2);
            $table->decimal('approved_amount', 14, 2)->nullable();
            $table->decimal('denied_amount', 14, 2)->nullable();
            $table->decimal('patient_responsibility', 14, 2)->nullable();
            $table->string('status', 30)->default('pending');
            $table->string('denial_code', 50)->nullable();
            $table->string('denial_reason', 255)->nullable();
            $table->timestamps();

            $table->index(['insurance_claim_id']);
            $table->index(['insurance_claim_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('insurance_claim_lines');
    }
};
