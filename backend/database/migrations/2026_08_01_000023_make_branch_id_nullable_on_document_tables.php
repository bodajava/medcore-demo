<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['invoices', 'payments', 'insurance_claims', 'lab_orders', 'prescriptions'] as $table) {
            Schema::table($table, function (Blueprint $blueprint): void {
                $blueprint->foreignId('branch_id')->nullable()->change();
            });
        }
    }

    public function down(): void
    {
        foreach (['invoices', 'payments', 'insurance_claims', 'lab_orders', 'prescriptions'] as $table) {
            Schema::table($table, function (Blueprint $blueprint): void {
                $blueprint->foreignId('branch_id')->nullable(false)->change();
            });
        }
    }
};
