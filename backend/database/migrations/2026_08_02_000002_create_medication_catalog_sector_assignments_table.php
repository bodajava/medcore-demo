<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('medication_catalog_sector_assignments', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->foreignId('catalog_item_id')->constrained('medication_catalog_items')->cascadeOnDelete();
            $table->string('sector_type', 20);
            $table->boolean('enabled')->default(true);
            $table->string('restrictions', 500)->nullable();
            $table->timestamps();

            $table->unique(['catalog_item_id', 'sector_type'], 'catalog_item_sector_unique');
            $table->index('sector_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('medication_catalog_sector_assignments');
    }
};
