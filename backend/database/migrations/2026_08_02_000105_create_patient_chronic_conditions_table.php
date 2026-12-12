<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patient_chronic_conditions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $table->string('code', 32)->nullable();
            $table->string('coding_system', 32)->nullable();
            $table->string('name');
            $table->date('diagnosed_on')->nullable();
            $table->string('status')->default('active');
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['company_id', 'patient_id', 'name']);
            $table->index(['company_id', 'patient_id', 'status']);
            $table->index(['code', 'coding_system']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_chronic_conditions');
    }
};
