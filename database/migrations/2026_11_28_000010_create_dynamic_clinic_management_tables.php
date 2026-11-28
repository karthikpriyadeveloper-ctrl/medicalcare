<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 120)->unique();
            $table->string('specialization', 120)->nullable();
            $table->foreignId('head_doctor_id')->nullable()->constrained('doctors')->nullOnDelete();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 160);
            $table->string('contact_person', 120)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email', 150)->nullable();
            $table->text('address')->nullable();
            $table->string('gst_number', 40)->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('clinic_rooms', function (Blueprint $table) {
            $table->id();
            $table->string('room_number', 30)->unique();
            $table->string('name', 120);
            $table->string('room_type', 40)->default('consultation')->index();
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->string('floor', 40)->nullable();
            $table->unsignedSmallInteger('bed_capacity')->default(1);
            $table->decimal('daily_charge', 10, 2)->default(0);
            $table->string('status', 25)->default('available')->index();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('clinic_beds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinic_room_id')->constrained('clinic_rooms')->cascadeOnDelete();
            $table->string('bed_number', 30);
            $table->string('status', 25)->default('available')->index();
            $table->foreignId('patient_id')->nullable()->constrained('patients')->nullOnDelete();
            $table->timestamp('admitted_at')->nullable();
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->unique(['clinic_room_id', 'bed_number']);
        });

        Schema::create('clinic_expenses', function (Blueprint $table) {
            $table->id();
            $table->string('expense_number', 40)->unique();
            $table->string('category', 50)->default('other')->index();
            $table->string('title', 180);
            $table->string('vendor_name', 150)->nullable();
            $table->foreignId('supplier_id')->nullable()->constrained('suppliers')->nullOnDelete();
            $table->decimal('amount', 10, 2);
            $table->date('expense_date')->index();
            $table->string('payment_method', 30)->default('cash');
            $table->string('reference_number', 80)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Staff HR details on users, doctors, nurses
        Schema::table('users', function (Blueprint $table) {
            $table->string('qualification', 160)->nullable()->after('blood_group');
            $table->unsignedSmallInteger('experience_years')->nullable()->after('qualification');
            $table->decimal('salary', 10, 2)->nullable()->after('experience_years');
            $table->string('shift', 100)->nullable()->after('salary');
            $table->date('joining_date')->nullable()->after('shift');
            $table->foreignId('department_id')->nullable()->after('joining_date')->constrained('departments')->nullOnDelete();
        });

        Schema::table('doctors', function (Blueprint $table) {
            $table->foreignId('department_id')->nullable()->after('user_id')->constrained('departments')->nullOnDelete();
            $table->decimal('salary', 10, 2)->nullable()->after('consultation_fee');
        });

        Schema::table('nurses', function (Blueprint $table) {
            $table->foreignId('department_id')->nullable()->after('user_id')->constrained('departments')->nullOnDelete();
            $table->decimal('salary', 10, 2)->nullable()->after('experience_years');
        });

        // Rich dynamic medicine fields & supplier links
        Schema::table('pharmacy_medicines', function (Blueprint $table) {
            $table->string('brand', 120)->nullable()->after('name');
            $table->string('default_dosage', 60)->nullable()->after('strength');
            $table->string('default_timing', 60)->nullable()->after('default_dosage');
            $table->string('default_duration', 60)->nullable()->after('default_timing');
            $table->decimal('purchase_price', 10, 2)->default(0)->after('manufacturer');
            $table->foreignId('supplier_id')->nullable()->after('manufacturer')->constrained('suppliers')->nullOnDelete();
        });

        Schema::table('pharmacy_batches', function (Blueprint $table) {
            $table->foreignId('supplier_id')->nullable()->after('pharmacy_medicine_id')->constrained('suppliers')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('pharmacy_batches', function (Blueprint $table) {
            $table->dropConstrainedForeignId('supplier_id');
        });

        Schema::table('pharmacy_medicines', function (Blueprint $table) {
            $table->dropConstrainedForeignId('supplier_id');
            $table->dropColumn(['brand', 'default_dosage', 'default_timing', 'default_duration', 'purchase_price']);
        });

        Schema::table('nurses', function (Blueprint $table) {
            $table->dropConstrainedForeignId('department_id');
            $table->dropColumn('salary');
        });

        Schema::table('doctors', function (Blueprint $table) {
            $table->dropConstrainedForeignId('department_id');
            $table->dropColumn('salary');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('department_id');
            $table->dropColumn(['qualification', 'experience_years', 'salary', 'shift', 'joining_date']);
        });

        Schema::dropIfExists('clinic_expenses');
        Schema::dropIfExists('clinic_beds');
        Schema::dropIfExists('clinic_rooms');
        Schema::dropIfExists('suppliers');
        Schema::dropIfExists('departments');
    }
};
