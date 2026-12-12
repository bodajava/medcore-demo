<?php

declare(strict_types=1);
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doctor_branch', function (Blueprint $table) {
            $table->id();
            $table->foreignId('doctor_id')->constrained()->onDelete('cascade');
            $table->foreignId('branch_id')->constrained()->onDelete('cascade');
            $table->boolean('is_primary')->default(false);
            $table->decimal('consultation_fee_override', 10, 2)->nullable();
            $table->timestamps();
            $table->unique(['doctor_id', 'branch_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doctor_branch');
    }
};
