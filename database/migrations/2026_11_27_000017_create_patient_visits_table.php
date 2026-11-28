<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patient_visits', function (Blueprint $table) {
            $table->id();
            $table->string('visit_number', 30)->unique();
            $table->unsignedInteger('token_number')->nullable();
            $table->date('visit_date')->index();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('appointment_id')->nullable()->constrained('appointments')->nullOnDelete();
            $table->foreignId('doctor_id')->nullable()->constrained('doctors')->nullOnDelete();
            $table->foreignId('service_id')->nullable()->constrained('services')->nullOnDelete();
            $table->string('patient_name');
            $table->string('patient_phone', 30)->index();
            $table->unsignedTinyInteger('patient_age')->nullable();
            $table->string('patient_gender', 20)->nullable();
            $table->string('visit_type', 20)->default('walk_in');
            $table->string('queue_status', 20)->default('waiting')->index();
            $table->string('blood_pressure', 30)->nullable();
            $table->string('temperature', 20)->nullable();
            $table->string('pulse_rate', 20)->nullable();
            $table->decimal('weight_kg', 5, 2)->nullable();
            $table->string('spo2', 20)->nullable();
            $table->text('chief_complaint')->nullable();
            $table->text('diagnosis')->nullable();
            $table->text('doctor_notes')->nullable();
            $table->date('follow_up_date')->nullable();
            $table->decimal('consultation_fee', 10, 2)->default(0);
            $table->decimal('treatment_fee', 10, 2)->default(0);
            $table->decimal('medicine_fee', 10, 2)->default(0);
            $table->decimal('total_bill', 10, 2)->default(0);
            $table->string('payment_mode', 20)->default('cash');
            $table->string('payment_status', 20)->default('paid');
            $table->timestamps();

            $table->index(['visit_date', 'queue_status']);
            $table->index(['patient_phone', 'visit_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_visits');
    }
};
