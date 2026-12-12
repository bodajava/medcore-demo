<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lab_results', function (Blueprint $table): void {
            $table->boolean('is_amended')->default(false)->after('notes');
            $table->unsignedBigInteger('supersedes_result_id')->nullable()->after('is_amended');
            $table->foreign('supersedes_result_id')
                ->references('id')
                ->on('lab_results')
                ->onDelete('set null');
            $table->index(['is_amended', 'lab_order_item_id']);
        });
    }

    public function down(): void
    {
        Schema::table('lab_results', function (Blueprint $table): void {
            $table->dropForeign(['supersedes_result_id']);
            $table->dropIndex(['is_amended', 'lab_order_item_id']);
            $table->dropColumn(['is_amended', 'supersedes_result_id']);
        });
    }
};
