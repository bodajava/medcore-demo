<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('medications', function (Blueprint $table) {
            $table->foreignId('catalog_item_id')
                ->nullable()
                ->after('id')
                ->constrained('medication_catalog_items')
                ->nullOnDelete();

            $table->unique(['company_id', 'catalog_item_id']);
        });
    }

    public function down(): void
    {
        Schema::table('medications', function (Blueprint $table) {
            $table->dropUnique(['company_id', 'catalog_item_id']);
            $table->dropConstrainedForeignId('catalog_item_id');
        });
    }
};
