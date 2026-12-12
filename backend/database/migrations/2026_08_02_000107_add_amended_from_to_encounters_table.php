<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('encounters', function (Blueprint $table) {
            $table->unsignedBigInteger('amended_from_id')->nullable()->after('admission_id');

            $table->foreign('amended_from_id')
                ->references('id')
                ->on('encounters')
                ->nullOnDelete();

            $table->index('amended_from_id', 'encounters_amended_from_index');
        });
    }

    public function down(): void
    {
        Schema::table('encounters', function (Blueprint $table) {
            $table->dropForeign(['amended_from_id']);
            $table->dropIndex('encounters_amended_from_index');
            $table->dropColumn('amended_from_id');
        });
    }
};
