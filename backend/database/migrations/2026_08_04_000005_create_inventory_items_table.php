<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_items', function (Blueprint $table) {
            $table->id();
            $table->string('uuid', 36)->unique();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('item_type')->default('medical_supply');
            $table->foreignId('medication_id')->nullable()->constrained('medications')->nullOnDelete();
            $table->string('sku');
            $table->string('barcode')->nullable();
            $table->string('name');
            $table->string('name_ar')->nullable();
            $table->string('category')->default('general');
            $table->string('base_unit')->default('unit');
            $table->string('purchase_unit')->default('unit');
            $table->decimal('conversion_factor', 14, 4)->default(1);
            $table->boolean('track_lots')->default(false);
            $table->boolean('track_expiry')->default(false);
            $table->boolean('track_serials')->default(false);
            $table->string('status')->default('active');
            $table->decimal('minimum_stock', 14, 3)->nullable();
            $table->decimal('maximum_stock', 14, 3)->nullable();
            $table->decimal('reorder_point', 14, 3)->nullable();
            $table->foreignId('preferred_supplier_id')->nullable()->constrained('suppliers')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['company_id', 'sku']);
            $table->unique(['company_id', 'barcode']);
            $table->index(['company_id', 'item_type']);
            $table->index(['company_id', 'category']);
            $table->index(['company_id', 'status']);
            $table->index(['company_id', 'medication_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_items');
    }
};
