<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_user_role', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->foreignId('company_user_id')->constrained('company_user')->cascadeOnDelete();
            $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['company_user_id', 'role_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_user_role');
    }
};
