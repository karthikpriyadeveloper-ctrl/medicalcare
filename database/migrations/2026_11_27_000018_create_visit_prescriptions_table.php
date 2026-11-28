<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('visit_prescriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_visit_id')->constrained('patient_visits')->cascadeOnDelete();
            $table->unsignedSmallInteger('sort_order')->default(1);
            $table->string('medicine_name');
            $table->string('medicine_type', 30)->default('Tablet');
            $table->string('dosage', 40)->default('1-0-1');
            $table->string('timing', 40)->default('After Food');
            $table->string('duration', 40)->default('3 Days');
            $table->unsignedSmallInteger('quantity')->default(1);
            $table->string('instructions')->nullable();
            $table->timestamps();

            $table->index(['patient_visit_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visit_prescriptions');
    }
};
