<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('medication_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('medication_id')->constrained()->cascadeOnDelete();
            $table->string('batch_number');
            $table->date('expiry_date');
            $table->decimal('quantity_received', 12, 3);
            $table->decimal('quantity_available', 12, 3);
            $table->decimal('unit_cost', 14, 2)->default(0);
            $table->string('supplier')->nullable();
            $table->timestamp('received_at');
            $table->timestamps();

            $table->unique(['branch_id', 'medication_id', 'batch_number']);
            $table->index(['company_id', 'branch_id']);
            $table->index(['company_id', 'expiry_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('medication_batches');
    }
};
