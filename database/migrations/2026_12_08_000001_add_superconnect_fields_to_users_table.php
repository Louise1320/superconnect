<?php

use App\Enums\UserRole;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default(UserRole::Registration->value)->after('email');
            $table->string('assigned_station')->nullable()->after('role');
            $table->string('station')->nullable()->after('assigned_station');
            $table->string('duty_status', 20)->default('on_duty')->after('station');
            $table->boolean('is_active')->default(true)->after('duty_status');
            $table->string('allowed_ip', 45)->nullable()->after('is_active');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'assigned_station', 'station', 'duty_status', 'is_active', 'allowed_ip']);
        });
    }
};
