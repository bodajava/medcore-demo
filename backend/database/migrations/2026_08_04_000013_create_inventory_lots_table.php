<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_lots', function (Blueprint $table) {
            $table->id();
            $table->string('uuid', 36)->unique();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('inventory_item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('warehouse_id')->constrained()->restrictOnDelete();
            $table->foreignId('warehouse_location_id')->nullable()->constrained('warehouse_locations')->nullOnDelete();
            $table->foreignId('goods_receipt_line_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('medication_batch_id')->nullable()->constrained('medication_batches')->nullOnDelete();
            $table->string('lot_number');
            $table->string('batch_number')->nullable();
            $table->date('manufactured_at')->nullable();
            $table->date('expires_at')->nullable();
            $table->decimal('received_quantity', 14, 3);
            $table->decimal('available_quantity', 14, 3);
            $table->decimal('reserved_quantity', 14, 3)->default(0);
            $table->decimal('quarantined_quantity', 14, 3)->default(0);
            $table->decimal('unit_cost', 18, 2);
            $table->string('status')->default('available');
            $table->timestamps();

            $table->index(['company_id', 'warehouse_id']);
            $table->index(['company_id', 'inventory_item_id']);
            $table->index(['company_id', 'status']);
            $table->index(['company_id', 'expires_at']);
            $table->unique(['company_id', 'warehouse_id', 'inventory_item_id', 'lot_number'], 'inv_lot_dimension_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_lots');
    }
};
