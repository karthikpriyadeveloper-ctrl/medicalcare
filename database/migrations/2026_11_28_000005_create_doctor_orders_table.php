<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doctor_orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number', 40)->unique();
            $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
            $table->foreignId('patient_visit_id')->nullable()->constrained('patient_visits')->nullOnDelete();
            $table->foreignId('doctor_id')->nullable()->constrained('doctors')->nullOnDelete();
            $table->foreignId('ordered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('completed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('order_type', 30)->default('nursing')->index();
            $table->string('priority', 20)->default('routine')->index();
            $table->string('status', 20)->default('pending')->index();
            $table->string('title', 180);
            $table->text('instructions');
            $table->text('execution_notes')->nullable();
            $table->timestamp('due_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'priority']);
            $table->index(['patient_id', 'status']);
        });

        Schema::table('visit_prescriptions', function (Blueprint $table) {
            $table->unsignedInteger('dispensed_quantity')->default(0)->after('is_given');
            $table->timestamp('dispensed_at')->nullable()->after('dispensed_quantity');
            $table->foreignId('dispensed_by')->nullable()->after('dispensed_at')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('visit_prescriptions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('dispensed_by');
            $table->dropColumn(['dispensed_quantity', 'dispensed_at']);
        });

        Schema::dropIfExists('doctor_orders');
    }
};
