<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointments', function (Blueprint $table) {
            $table->id();
            $table->string('appointment_number', 30)->unique();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('doctor_id')->constrained('doctors')->cascadeOnDelete();
            $table->string('specialization');
            $table->date('appointment_date')->index();
            $table->time('appointment_time');
            $table->string('patient_name');
            $table->string('patient_email');
            $table->string('patient_phone', 30);
            $table->unsignedTinyInteger('patient_age')->nullable();
            $table->string('patient_gender', 20)->nullable();
            $table->text('symptoms');
            $table->string('status', 20)->default('pending')->index();
            $table->text('notes')->nullable();
            $table->decimal('consultation_fee', 10, 2)->default(0);
            $table->timestamps();

            $table->index(['doctor_id', 'appointment_date', 'appointment_time'], 'appointments_doctor_slot_idx');
            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointments');
    }
};
