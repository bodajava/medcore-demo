<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('insurance_pre_authorizations', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
            $table->foreignId('patient_insurance_policy_id')->constrained('patient_insurance_policies')->cascadeOnDelete();
            $table->foreignId('encounter_id')->nullable()->constrained('encounters')->nullOnDelete();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('pre_authorization_number', 30);
            $table->text('authorization_number')->nullable();
            $table->string('service_type', 50);
            $table->decimal('requested_amount', 14, 2);
            $table->decimal('approved_amount', 14, 2)->nullable();
            $table->timestamp('requested_at');
            $table->timestamp('responded_at')->nullable();
            $table->date('valid_from')->nullable();
            $table->date('valid_to')->nullable();
            $table->string('status', 30)->default('draft');
            $table->string('denial_code', 50)->nullable();
            $table->string('denial_reason', 255)->nullable();
            $table->string('notes', 500)->nullable();
            $table->timestamps();

            $table->unique(['company_id', 'pre_authorization_number'], 'preauth_company_number_unique');
            $table->index(['company_id', 'status']);
            $table->index(['company_id', 'patient_id']);
            $table->index(['company_id', 'patient_insurance_policy_id'], 'preauth_company_policy_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('insurance_pre_authorizations');
    }
};
