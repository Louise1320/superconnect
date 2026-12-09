<?php

use App\Enums\RecordSensitivity;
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
        Schema::create('patients', function (Blueprint $table) {
            $table->id();
            $table->string('patient_no')->unique();
            $table->string('first_name');
            $table->string('last_name');
            $table->date('birthdate');
            $table->string('sex', 16);
            $table->text('contact_no');
            $table->string('barangay')->index();
            $table->text('address');
            $table->text('philhealth_pin')->nullable();
            $table->string('sensitivity')->default(RecordSensitivity::Standard->value);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('patients');
    }
};
