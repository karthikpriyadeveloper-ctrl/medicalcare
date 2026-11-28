<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('doctors', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('id')->constrained('users')->nullOnDelete();
        });

        Schema::table('patient_visits', function (Blueprint $table) {
            $table->foreignId('nurse_id')->nullable()->after('doctor_id')->constrained('nurses')->nullOnDelete();
            $table->decimal('injection_fee', 10, 2)->default(0)->after('consultation_fee');
            $table->text('nurse_instructions')->nullable()->after('doctor_notes');
            $table->timestamp('nurse_notified_at')->nullable()->after('payment_status');
            $table->timestamp('nurse_completed_at')->nullable()->after('nurse_notified_at');
            $table->timestamp('bill_sent_whatsapp_at')->nullable()->after('nurse_completed_at');
        });

        Schema::table('visit_prescriptions', function (Blueprint $table) {
            $table->decimal('unit_price', 10, 2)->default(0)->after('quantity');
            $table->decimal('line_total', 10, 2)->default(0)->after('unit_price');
            $table->boolean('is_given')->default(false)->after('instructions');
        });
    }

    public function down(): void
    {
        Schema::table('visit_prescriptions', function (Blueprint $table) {
            $table->dropColumn(['unit_price', 'line_total', 'is_given']);
        });

        Schema::table('patient_visits', function (Blueprint $table) {
            $table->dropConstrainedForeignId('nurse_id');
            $table->dropColumn([
                'injection_fee',
                'nurse_instructions',
                'nurse_notified_at',
                'nurse_completed_at',
                'bill_sent_whatsapp_at',
            ]);
        });

        Schema::table('doctors', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
        });
    }
};
