<?php

declare(strict_types=1);
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doctors', function (Blueprint $table) {
            $table->id();
            $table->uuid()->unique();
            $table->foreignId('company_id')->constrained()->onDelete('cascade');
            $table->foreignId('user_id')->nullable()->constrained()->onDelete('set null');
            $table->string('employee_number', 50)->nullable();
            $table->string('name', 255);
            $table->string('name_ar', 255)->nullable();
            $table->string('email', 255)->nullable();
            $table->string('phone', 50);
            $table->string('specialty', 255);
            $table->string('department', 255)->nullable();
            $table->string('license_number', 100)->nullable();
            $table->date('license_expiry_date')->nullable();
            $table->text('education')->nullable();
            $table->unsignedInteger('experience_years')->default(0);
            $table->decimal('consultation_fee', 10, 2)->default(0);
            $table->string('status', 20)->default('available');
            $table->decimal('rating', 3, 2)->default(0);
            $table->string('avatar', 500)->nullable();
            $table->json('schedule')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['company_id', 'employee_number']);
            $table->unique(['company_id', 'license_number']);
            $table->index(['company_id', 'status']);
            $table->index(['company_id', 'specialty']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doctors');
    }
};
