<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lab_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lab_order_item_id')->constrained()->cascadeOnDelete();
            $table->string('parameter');
            $table->string('value');
            $table->decimal('numeric_value', 14, 4)->nullable();
            $table->string('unit')->nullable();
            $table->decimal('reference_low', 14, 4)->nullable();
            $table->decimal('reference_high', 14, 4)->nullable();
            $table->string('flag')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('entered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->index(['lab_order_item_id']);
            $table->index(['flag']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lab_results');
    }
};
