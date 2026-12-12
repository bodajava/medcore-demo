<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->uuid('uuid')->unique();
            $table->string('code', 50);
            $table->string('name');
            $table->string('name_ar')->nullable();
            $table->string('type', 50)->default('general'); // general, icu, emergency, surgical, pediatric, maternity
            $table->integer('floor')->default(1);
            $table->string('gender_restriction', 20)->nullable(); // male, female, none
            $table->integer('capacity')->default(0);
            $table->string('status', 30)->default('active');
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['company_id', 'code']);
            $table->index(['company_id', 'branch_id', 'status']);
        });

        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('ward_id')->constrained()->cascadeOnDelete();
            $table->uuid('uuid')->unique();
            $table->string('code', 50);
            $table->string('name');
            $table->string('name_ar')->nullable();
            $table->string('room_type', 50)->default('ipd'); // ipd, icu, operation, recovery, emergency, consultation
            $table->integer('floor')->default(1);
            $table->integer('capacity')->default(1);
            $table->string('status', 30)->default('available'); // available, occupied, maintenance, cleaning, blocked
            $table->decimal('daily_rate', 12, 2)->default(0.00);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['company_id', 'code']);
            $table->index(['company_id', 'ward_id', 'status']);
        });

        Schema::create('beds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('ward_id')->constrained()->cascadeOnDelete();
            $table->foreignId('room_id')->constrained()->cascadeOnDelete();
            $table->uuid('uuid')->unique();
            $table->string('code', 50);
            $table->string('label');
            $table->string('bed_type', 50)->default('standard'); // standard, icu, electric, pediatric
            $table->string('status', 30)->default('available'); // available, occupied, maintenance, cleaning, blocked
            $table->unsignedBigInteger('current_admission_id')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['room_id', 'code']);
            $table->index(['company_id', 'room_id', 'status']);
        });

        Schema::create('admissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->uuid('uuid')->unique();
            $table->string('admission_number', 50);
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $table->foreignId('attending_doctor_id')->nullable()->constrained('doctors')->nullOnDelete();
            $table->string('source', 50)->default('direct'); // appointment, emergency, referral, direct
            $table->string('admission_type', 50)->default('inpatient'); // inpatient, day_surgery, observation, icu
            $table->string('priority', 30)->default('routine'); // routine, urgent, emergency
            $table->string('status', 30)->default('admitted'); // admitted, transferred, discharged, cancelled
            $table->dateTime('admitted_at');
            $table->dateTime('expected_discharge_at')->nullable();
            $table->dateTime('discharged_at')->nullable();
            $table->text('reason');
            $table->text('diagnosis')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->foreignId('discharged_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['company_id', 'admission_number']);
            $table->index(['company_id', 'patient_id', 'status']);
        });

        Schema::table('beds', function (Blueprint $table) {
            $table->foreign('current_admission_id')->references('id')->on('admissions')->nullOnDelete();
        });

        Schema::create('bed_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->uuid('uuid')->unique();
            $table->foreignId('admission_id')->constrained()->cascadeOnDelete();
            $table->foreignId('bed_id')->constrained()->cascadeOnDelete();
            $table->dateTime('assigned_at');
            $table->dateTime('released_at')->nullable();
            $table->string('assignment_type', 30)->default('admission'); // admission, transfer
            $table->text('reason')->nullable();
            $table->foreignId('assigned_by')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->index(['company_id', 'admission_id', 'released_at']);
        });

        Schema::create('nursing_vitals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->uuid('uuid')->unique();
            $table->foreignId('admission_id')->constrained()->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $table->foreignId('recorded_by')->constrained('users')->cascadeOnDelete();
            $table->dateTime('recorded_at');
            $table->decimal('temperature', 5, 2)->nullable();
            $table->integer('pulse')->nullable();
            $table->integer('respiratory_rate')->nullable();
            $table->integer('systolic_bp')->nullable();
            $table->integer('diastolic_bp')->nullable();
            $table->integer('oxygen_saturation')->nullable();
            $table->decimal('blood_glucose', 6, 2)->nullable();
            $table->decimal('weight', 6, 2)->nullable();
            $table->decimal('height', 6, 2)->nullable();
            $table->integer('pain_score')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'admission_id', 'recorded_at']);
        });

        Schema::create('nursing_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->uuid('uuid')->unique();
            $table->foreignId('admission_id')->constrained()->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $table->foreignId('author_id')->constrained('users')->cascadeOnDelete();
            $table->string('note_type', 50)->default('general'); // general, shift_handover, assessment, incident, doctor_rounds
            $table->text('content');
            $table->dateTime('recorded_at');
            $table->timestamps();

            $table->index(['company_id', 'admission_id', 'recorded_at']);
        });

        Schema::create('care_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->uuid('uuid')->unique();
            $table->foreignId('admission_id')->constrained()->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('diagnosis_or_problem');
            $table->text('goal');
            $table->text('interventions');
            $table->string('status', 30)->default('active'); // active, completed, cancelled
            $table->dateTime('started_at');
            $table->dateTime('completed_at')->nullable();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->index(['company_id', 'admission_id', 'status']);
        });

        Schema::create('room_maintenance_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->uuid('uuid')->unique();
            $table->foreignId('room_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('bed_id')->nullable()->constrained()->nullOnDelete();
            $table->text('description');
            $table->string('priority', 30)->default('medium'); // low, medium, high, urgent
            $table->string('status', 30)->default('requested'); // requested, in_progress, completed, cancelled
            $table->foreignId('requested_by')->constrained('users')->cascadeOnDelete();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('requested_at');
            $table->dateTime('scheduled_at')->nullable();
            $table->dateTime('completed_at')->nullable();
            $table->text('completion_notes')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('room_maintenance_requests');
        Schema::dropIfExists('care_plans');
        Schema::dropIfExists('nursing_notes');
        Schema::dropIfExists('nursing_vitals');
        Schema::dropIfExists('bed_assignments');

        Schema::table('beds', function (Blueprint $table) {
            $table->dropForeign(['current_admission_id']);
        });

        Schema::dropIfExists('admissions');
        Schema::dropIfExists('beds');
        Schema::dropIfExists('rooms');
        Schema::dropIfExists('wards');
    }
};
