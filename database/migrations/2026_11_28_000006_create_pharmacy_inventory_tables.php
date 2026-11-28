<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pharmacy_medicines', function (Blueprint $table) {
            $table->id();
            $table->string('sku', 40)->unique();
            $table->string('name', 160);
            $table->string('generic_name', 160)->nullable();
            $table->string('category', 60)->default('Tablet')->index();
            $table->string('strength', 60)->nullable();
            $table->string('manufacturer', 120)->nullable();
            $table->decimal('unit_price', 10, 2)->default(0);
            $table->unsignedInteger('reorder_level')->default(20);
            $table->boolean('requires_prescription')->default(false);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('pharmacy_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pharmacy_medicine_id')->constrained('pharmacy_medicines')->cascadeOnDelete();
            $table->string('batch_number', 60);
            $table->string('supplier_name', 120)->nullable();
            $table->date('expiry_date')->index();
            $table->unsignedInteger('quantity_received');
            $table->unsignedInteger('quantity_available')->index();
            $table->decimal('cost_price', 10, 2)->default(0);
            $table->decimal('unit_price', 10, 2)->default(0);
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('received_at')->useCurrent();
            $table->timestamps();

            $table->unique(['pharmacy_medicine_id', 'batch_number']);
            $table->index(['pharmacy_medicine_id', 'expiry_date']);
        });

        Schema::create('prescription_dispensations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('visit_prescription_id')->nullable()->constrained('visit_prescriptions')->nullOnDelete();
            $table->foreignId('patient_visit_id')->nullable()->constrained('patient_visits')->nullOnDelete();
            $table->foreignId('patient_id')->nullable()->constrained('patients')->nullOnDelete();
            $table->foreignId('pharmacy_medicine_id')->constrained('pharmacy_medicines')->cascadeOnDelete();
            $table->foreignId('pharmacy_batch_id')->nullable()->constrained('pharmacy_batches')->nullOnDelete();
            $table->foreignId('dispensed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('quantity');
            $table->decimal('unit_price', 10, 2)->default(0);
            $table->decimal('total_amount', 10, 2)->default(0);
            $table->string('notes', 255)->nullable();
            $table->timestamp('dispensed_at')->useCurrent()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prescription_dispensations');
        Schema::dropIfExists('pharmacy_batches');
        Schema::dropIfExists('pharmacy_medicines');
    }
};
