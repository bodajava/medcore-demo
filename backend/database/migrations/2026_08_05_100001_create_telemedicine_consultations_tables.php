<?php

declare(strict_types=1);
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('consultations', function (Blueprint $table) {
            $table->id();
            $table->uuid()->unique();
            $table->foreignId('company_id')->constrained()->onDelete('cascade');
            $table->foreignId('branch_id')->constrained()->onDelete('cascade');
            $table->foreignId('appointment_id')->unique()->constrained()->onDelete('cascade');
            $table->foreignId('doctor_id')->constrained()->onDelete('cascade');
            $table->foreignId('patient_id')->constrained()->onDelete('cascade');
            $table->string('status', 20)->default('waiting');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();
            $table->index(['company_id', 'status']);
            $table->index(['company_id', 'doctor_id', 'status']);
            $table->index(['company_id', 'patient_id', 'status']);
        });

        Schema::create('consultation_messages', function (Blueprint $table) {
            $table->id();
            $table->uuid()->unique();
            $table->foreignId('company_id')->constrained()->onDelete('cascade');
            $table->foreignId('consultation_id')->constrained()->onDelete('cascade');
            $table->foreignId('sender_user_id')->constrained('users')->onDelete('cascade');
            $table->string('sender_role', 10);
            $table->text('body');
            $table->timestamps();
            $table->index(['consultation_id', 'id']);
        });

        Schema::create('consultation_signals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->onDelete('cascade');
            $table->foreignId('consultation_id')->constrained()->onDelete('cascade');
            $table->foreignId('sender_user_id')->constrained('users')->onDelete('cascade');
            $table->string('sender_role', 10);
            $table->string('type', 15);
            $table->json('payload');
            $table->timestamp('created_at')->nullable();
            $table->index(['consultation_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('consultation_signals');
        Schema::dropIfExists('consultation_messages');
        Schema::dropIfExists('consultations');
    }
};
