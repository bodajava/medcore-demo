<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('insurance_remittances', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $table->foreignId('payer_id')->constrained('insurance_payers')->cascadeOnDelete();
            $table->string('remittance_number', 30);
            $table->timestamp('received_at');
            $table->decimal('total_amount', 14, 2);
            $table->decimal('unapplied_amount', 14, 2);
            $table->string('status', 30)->default('received');
            $table->string('reference', 100)->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['company_id', 'remittance_number']);
            $table->index(['company_id', 'payer_id']);
            $table->index(['company_id', 'status']);
            $table->index(['company_id', 'received_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('insurance_remittances');
    }
};
