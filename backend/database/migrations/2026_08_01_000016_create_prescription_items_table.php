<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('prescription_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('prescription_id')->constrained()->cascadeOnDelete();
            $table->foreignId('medication_id')->constrained()->cascadeOnDelete();
            $table->string('dose');
            $table->string('route');
            $table->string('frequency');
            $table->string('duration');
            $table->decimal('quantity', 12, 3);
            $table->text('instructions')->nullable();
            $table->boolean('substitution_allowed')->default(false);
            $table->timestamps();

            $table->index(['prescription_id']);
            $table->index(['medication_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prescription_items');
    }
};
