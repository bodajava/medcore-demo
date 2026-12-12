<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dispensing_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dispensing_id')->constrained()->cascadeOnDelete();
            $table->foreignId('prescription_item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('medication_batch_id')->constrained()->cascadeOnDelete();
            $table->decimal('quantity_dispensed', 12, 3);
            $table->timestamps();

            $table->index(['dispensing_id']);
            $table->index(['prescription_item_id']);
            $table->index(['medication_batch_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dispensing_items');
    }
};
