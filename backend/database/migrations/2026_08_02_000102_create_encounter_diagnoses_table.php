<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('encounter_diagnoses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('encounter_id')->constrained()->cascadeOnDelete();
            $table->string('code', 32)->nullable();
            $table->string('coding_system', 32)->nullable();
            $table->string('description');
            $table->string('type')->default('provisional');
            $table->boolean('is_primary')->default(false);
            $table->timestamp('diagnosed_at');
            $table->foreignId('diagnosed_by')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->index(['encounter_id', 'type']);
            $table->index(['encounter_id', 'is_primary']);
            $table->index(['code', 'coding_system']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('encounter_diagnoses');
    }
};
