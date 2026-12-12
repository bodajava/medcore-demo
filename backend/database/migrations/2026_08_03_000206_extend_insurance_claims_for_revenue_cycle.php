<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Additive extension of the existing insurance_claims table for the
     * Phase 2-I revenue cycle. Existing columns are preserved untouched.
     */
    public function up(): void
    {
        Schema::table('insurance_claims', function (Blueprint $table) {
            $table->foreignId('payer_id')->nullable()->after('invoice_id')->constrained('insurance_payers')->nullOnDelete();
            $table->foreignId('plan_id')->nullable()->after('payer_id')->constrained('insurance_plans')->nullOnDelete();
            $table->foreignId('patient_policy_id')->nullable()->after('plan_id')->constrained('patient_insurance_policies')->nullOnDelete();
            $table->foreignId('encounter_id')->nullable()->after('patient_policy_id')->constrained('encounters')->nullOnDelete();
            $table->foreignId('pre_authorization_id')->nullable()->after('encounter_id')->constrained('insurance_pre_authorizations')->nullOnDelete();
            $table->string('external_claim_number', 100)->nullable()->after('claim_number');
            $table->string('claim_type', 30)->default('professional')->after('external_claim_number');
            $table->decimal('total_claimed', 14, 2)->nullable()->after('submitted_amount');
            $table->decimal('total_approved', 14, 2)->nullable()->after('total_claimed');
            $table->decimal('total_denied', 14, 2)->nullable()->after('total_approved');
            $table->decimal('total_paid', 14, 2)->default(0)->after('total_denied');
            $table->decimal('patient_responsibility', 14, 2)->nullable()->after('total_paid');
            $table->timestamp('adjudicated_at')->nullable()->after('processed_at');
            $table->timestamp('closed_at')->nullable()->after('adjudicated_at');
            $table->unsignedInteger('version')->default(1)->after('closed_at');
            $table->foreignId('parent_claim_id')->nullable()->after('version')->constrained('insurance_claims')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();

            $table->index(['company_id', 'payer_id']);
            $table->index(['company_id', 'patient_policy_id']);
            $table->index(['company_id', 'invoice_id']);
            $table->index(['company_id', 'submitted_at']);
            $table->index(['company_id', 'parent_claim_id']);
        });
    }

    public function down(): void
    {
        Schema::table('insurance_claims', function (Blueprint $table) {
            $table->dropForeign(['payer_id']);
            $table->dropForeign(['plan_id']);
            $table->dropForeign(['patient_policy_id']);
            $table->dropForeign(['encounter_id']);
            $table->dropForeign(['pre_authorization_id']);
            $table->dropForeign(['parent_claim_id']);
            $table->dropForeign(['updated_by']);
            $table->dropIndex(['company_id_payer_id']);
            $table->dropIndex(['company_id_patient_policy_id']);
            $table->dropIndex(['company_id_invoice_id']);
            $table->dropIndex(['company_id_submitted_at']);
            $table->dropIndex(['company_id_parent_claim_id']);
            $table->dropColumn([
                'payer_id', 'plan_id', 'patient_policy_id', 'encounter_id',
                'pre_authorization_id', 'external_claim_number', 'claim_type',
                'total_claimed', 'total_approved', 'total_denied', 'total_paid',
                'patient_responsibility', 'adjudicated_at', 'closed_at',
                'version', 'parent_claim_id', 'updated_by',
            ]);
        });
    }
};
