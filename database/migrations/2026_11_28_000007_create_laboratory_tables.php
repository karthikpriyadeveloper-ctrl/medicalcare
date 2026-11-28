<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lab_tests', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 160);
            $table->string('category', 80)->default('Biochemistry')->index();
            $table->string('sample_type', 60)->default('Blood');
            $table->string('normal_range', 120)->nullable();
            $table->string('unit', 40)->nullable();
            $table->decimal('price', 10, 2)->default(0);
            $table->unsignedSmallInteger('turnaround_hours')->default(24);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('lab_orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number', 40)->unique();
            $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
            $table->foreignId('patient_visit_id')->nullable()->constrained('patient_visits')->nullOnDelete();
            $table->foreignId('doctor_id')->nullable()->constrained('doctors')->nullOnDelete();
            $table->foreignId('ordered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('priority', 20)->default('routine')->index();
            $table->string('status', 25)->default('ordered')->index();
            $table->text('clinical_notes')->nullable();
            $table->timestamp('sample_collected_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->string('report_path', 255)->nullable();
            $table->string('report_original_name', 180)->nullable();
            $table->decimal('total_amount', 10, 2)->default(0);
            $table->timestamps();

            $table->index(['status', 'priority']);
            $table->index(['patient_id', 'status']);
        });

        Schema::create('lab_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lab_order_id')->constrained('lab_orders')->cascadeOnDelete();
            $table->foreignId('lab_test_id')->constrained('lab_tests')->cascadeOnDelete();
            $table->string('test_name', 160);
            $table->decimal('price', 10, 2)->default(0);
            $table->string('result_value', 160)->nullable();
            $table->string('normal_range', 120)->nullable();
            $table->string('unit', 40)->nullable();
            $table->boolean('is_abnormal')->default(false);
            $table->text('technician_notes')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lab_order_items');
        Schema::dropIfExists('lab_orders');
        Schema::dropIfExists('lab_tests');
    }
};
