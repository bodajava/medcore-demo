<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('insurance_eligibility_checks', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $table->foreignId('patient_insurance_policy_id')->constrained('patient_insurance_policies')->cascadeOnDelete();
            $table->foreignId('encounter_id')->nullable()->constrained('encounters')->nullOnDelete();
            $table->timestamp('checked_at');
            $table->foreignId('checked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 30)->default('pending');
            $table->decimal('coverage_percentage', 5, 2)->nullable();
            $table->decimal('remaining_limit', 14, 2)->nullable();
            $table->decimal('deductible_remaining', 14, 2)->nullable();
            $table->string('response_code', 50)->nullable();
            $table->string('response_summary', 255)->nullable();
            $table->string('raw_response_path', 255)->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'patient_insurance_policy_id', 'checked_at'], 'eligibility_company_policy_checked_idx');
            $table->index(['company_id', 'branch_id']);
            $table->index(['company_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('insurance_eligibility_checks');
    }
};
