<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('prescription_items', function (Blueprint $table) {
            $table->string('dose')->nullable()->change();
            $table->string('route')->nullable()->change();
            $table->string('frequency')->nullable()->change();
            $table->string('duration')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('prescription_items', function (Blueprint $table) {
            $table->string('dose')->nullable(false)->change();
            $table->string('route')->nullable(false)->change();
            $table->string('frequency')->nullable(false)->change();
            $table->string('duration')->nullable(false)->change();
        });
    }
};
