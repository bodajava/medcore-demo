<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->uuid('uuid')->unique()->after('id');
            $table->string('name_ar', 255)->nullable()->after('name');
            $table->string('phone', 50)->nullable()->after('email');
            $table->string('status', 20)->default('active')->after('phone');
            $table->string('locale', 10)->default('ar')->after('status');
            $table->string('timezone', 100)->nullable()->after('locale');
            $table->dateTime('last_login_at')->nullable()->after('timezone');
            $table->string('last_login_ip', 45)->nullable()->after('last_login_at');
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'uuid',
                'name_ar',
                'phone',
                'status',
                'locale',
                'timezone',
                'last_login_at',
                'last_login_ip',
                'deleted_at',
            ]);
        });
    }
};
