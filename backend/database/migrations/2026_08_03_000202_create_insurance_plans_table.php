<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('insurance_plans', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('insurance_payer_id')->constrained('insurance_payers')->cascadeOnDelete();
            $table->string('code', 50);
            $table->string('name', 150);
            $table->string('plan_type', 30)->default('hmo');
            $table->decimal('coverage_percentage', 5, 2)->default(100.00);
            $table->decimal('deductible_amount', 14, 2)->default(0);
            $table->decimal('copay_amount', 14, 2)->default(0);
            $table->decimal('annual_limit', 14, 2)->nullable();
            $table->boolean('requires_pre_authorization')->default(false);
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->string('status', 30)->default('active');
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['company_id', 'insurance_payer_id', 'code']);
            $table->index(['company_id', 'status']);
            $table->index(['company_id', 'insurance_payer_id']);
            $table->index(['company_id', 'plan_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('insurance_plans');
    }
};
