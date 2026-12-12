<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('insurance_remittance_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('remittance_id')->constrained('insurance_remittances')->cascadeOnDelete();
            $table->foreignId('insurance_claim_id')->constrained('insurance_claims')->cascadeOnDelete();
            $table->foreignId('insurance_claim_line_id')->nullable()->constrained('insurance_claim_lines')->nullOnDelete();
            $table->decimal('paid_amount', 14, 2);
            $table->decimal('adjustment_amount', 14, 2)->default(0);
            $table->decimal('patient_responsibility', 14, 2)->default(0);
            $table->string('adjustment_code', 50)->nullable();
            $table->string('adjustment_reason', 255)->nullable();
            $table->timestamps();

            $table->index(['remittance_id']);
            $table->index(['insurance_claim_id']);
            $table->unique(['remittance_id', 'insurance_claim_id'], 'remittance_lines_remittance_claim_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('insurance_remittance_lines');
    }
};
