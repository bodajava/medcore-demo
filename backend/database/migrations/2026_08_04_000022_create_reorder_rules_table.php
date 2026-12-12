<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reorder_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('warehouse_id')->constrained()->cascadeOnDelete();
            $table->foreignId('inventory_item_id')->constrained()->cascadeOnDelete();
            $table->decimal('minimum_quantity', 14, 3);
            $table->decimal('reorder_point', 14, 3);
            $table->decimal('reorder_quantity', 14, 3);
            $table->decimal('maximum_quantity', 14, 3)->nullable();
            $table->foreignId('preferred_supplier_id')->nullable()->constrained('suppliers')->nullOnDelete();
            $table->unsignedInteger('lead_time_days')->default(0);
            $table->boolean('enabled')->default(true);
            $table->timestamps();

            $table->unique(['company_id', 'warehouse_id', 'inventory_item_id'], 'reorder_rule_dimension_unique');
            $table->index(['company_id', 'warehouse_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reorder_rules');
    }
};
