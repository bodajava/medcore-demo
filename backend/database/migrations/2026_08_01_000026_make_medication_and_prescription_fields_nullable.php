<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('medications', function (Blueprint $table) {
            $table->string('dosage_form')->nullable()->change();
            $table->string('strength')->nullable()->change();
            $table->string('unit')->nullable()->change();
        });

        Schema::table('prescriptions', function (Blueprint $table) {
            $table->foreignId('doctor_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('medications', function (Blueprint $table) {
            $table->string('dosage_form')->nullable(false)->change();
            $table->string('strength')->nullable(false)->change();
            $table->string('unit')->nullable(false)->change();
        });

        Schema::table('prescriptions', function (Blueprint $table) {
            $table->foreignId('doctor_id')->nullable(false)->change();
        });
    }
};
