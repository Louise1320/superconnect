<?php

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
        Schema::create('abac_settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('enforce_clinic_hours')->default(false);
            $table->unsignedTinyInteger('allowed_start_hour')->default(6);
            $table->unsignedTinyInteger('allowed_end_hour')->default(22);
            $table->boolean('enforce_duty_status')->default(true);
            $table->boolean('enforce_ip_restriction')->default(true);
            $table->string('allowed_terminal_ips')->nullable();
            $table->boolean('deny_admin_clinical_details')->default(true);
            $table->boolean('allow_doctor_continuity_of_care')->default(true);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('abac_settings');
    }
};
