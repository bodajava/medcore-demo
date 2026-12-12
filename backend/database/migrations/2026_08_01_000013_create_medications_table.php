<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('medications', function (Blueprint $table) {
            $table->id();
            $table->uuid()->unique();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('sku');
            $table->string('generic_name');
            $table->string('brand_name')->nullable();
            $table->string('name_ar')->nullable();
            $table->string('dosage_form');
            $table->string('strength');
            $table->string('unit');
            $table->string('barcode')->nullable();
            $table->boolean('requires_prescription')->default(true);
            $table->boolean('controlled_substance')->default(false);
            $table->decimal('reorder_level', 12, 3)->default(0);
            $table->string('status')->default('active');
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['company_id', 'sku']);
            $table->index(['company_id', 'status']);
            $table->index(['company_id', 'controlled_substance']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('medications');
    }
};
