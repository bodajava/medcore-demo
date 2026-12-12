<?php

declare(strict_types=1);
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patients', function (Blueprint $table) {
            $table->id();
            $table->uuid()->unique();
            $table->foreignId('company_id')->constrained()->onDelete('cascade');
            $table->foreignId('branch_id')->nullable()->constrained()->onDelete('set null');
            $table->string('medical_record_number', 50);
            $table->string('name', 255);
            $table->string('name_ar', 255)->nullable();
            $table->string('national_id', 50)->nullable();
            $table->date('date_of_birth')->nullable();
            $table->string('gender', 20)->default('male');
            $table->string('phone', 50);
            $table->string('email', 255)->nullable();
            $table->string('blood_type', 10)->nullable();
            $table->string('marital_status', 20)->nullable();
            $table->string('nationality', 100)->nullable();
            $table->json('address')->nullable();
            $table->json('emergency_contact')->nullable();
            $table->string('insurance_provider', 255)->nullable();
            $table->string('insurance_policy_number', 100)->nullable();
            $table->date('insurance_expiry_date')->nullable();
            $table->json('allergies')->nullable();
            $table->json('chronic_diseases')->nullable();
            $table->string('status', 20)->default('active');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['company_id', 'medical_record_number']);
            $table->index(['company_id', 'status']);
            $table->index(['company_id', 'phone']);
            $table->index(['company_id', 'branch_id']);
            $table->index(['company_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patients');
    }
};
