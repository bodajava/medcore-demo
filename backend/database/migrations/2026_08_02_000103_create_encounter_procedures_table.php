<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('encounter_procedures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('encounter_id')->constrained()->cascadeOnDelete();
            $table->string('code', 32)->nullable();
            $table->string('coding_system', 32)->nullable();
            $table->string('name');
            $table->text('description')->nullable();
            $table->timestamp('performed_at')->nullable();
            $table->foreignId('performed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status')->default('planned');
            $table->timestamps();

            $table->index(['encounter_id', 'status']);
            $table->index(['encounter_id', 'performed_at']);
            $table->index(['code', 'coding_system']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('encounter_procedures');
    }
};
