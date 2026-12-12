<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('medication_catalog_items', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->uuid('uuid')->unique();
            $table->string('source_code', 100)->nullable();
            $table->string('registration_number', 100)->nullable();
            $table->string('gtin', 20)->nullable();
            $table->string('barcode', 100)->nullable();
            $table->string('sku', 100)->nullable();
            $table->string('generic_name', 255);
            $table->string('brand_name', 255)->nullable();
            $table->string('name_ar', 255)->nullable();
            $table->string('scientific_name', 255)->nullable();
            $table->string('active_ingredient', 255)->nullable();
            $table->string('dosage_form', 100)->nullable();
            $table->string('strength', 100)->nullable();
            $table->decimal('strength_value', 14, 6)->nullable();
            $table->string('strength_unit', 30)->nullable();
            $table->string('route', 50)->nullable();
            $table->string('package_size', 100)->nullable();
            $table->string('package_unit', 30)->nullable();
            $table->string('manufacturer', 255)->nullable();
            $table->string('country_of_origin', 2)->nullable();
            $table->string('atc_code', 20)->nullable();
            $table->boolean('controlled_substance')->default(false);
            $table->boolean('requires_prescription')->default(true);
            $table->boolean('cold_chain')->default(false);
            $table->string('status', 20)->default('active');
            $table->string('source_name', 100)->nullable();
            $table->string('source_version', 100)->nullable();
            $table->string('row_fingerprint', 64)->unique();
            $table->timestamp('imported_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique('gtin');
            $table->unique('barcode');
            $table->unique(['source_name', 'source_code']);

            $table->index('registration_number');
            $table->index('generic_name');
            $table->index('brand_name');
            $table->index('atc_code');
            $table->index('status');
            $table->index('source_name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('medication_catalog_items');
    }
};
