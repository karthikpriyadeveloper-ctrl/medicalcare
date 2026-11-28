<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clinic_invoices', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number', 40)->unique();
            $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
            $table->foreignId('patient_visit_id')->nullable()->constrained('patient_visits')->nullOnDelete();
            $table->foreignId('lab_order_id')->nullable()->constrained('lab_orders')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->date('issue_date')->index();
            $table->date('due_date')->nullable();
            $table->string('status', 20)->default('unpaid')->index();
            $table->decimal('subtotal', 10, 2)->default(0);
            $table->decimal('discount_amount', 10, 2)->default(0);
            $table->decimal('tax_rate', 5, 2)->default(0);
            $table->decimal('tax_amount', 10, 2)->default(0);
            $table->decimal('total_amount', 10, 2)->default(0);
            $table->decimal('paid_amount', 10, 2)->default(0);
            $table->decimal('refunded_amount', 10, 2)->default(0);
            $table->decimal('balance_due', 10, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'issue_date']);
        });

        Schema::create('clinic_invoice_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinic_invoice_id')->constrained('clinic_invoices')->cascadeOnDelete();
            $table->string('item_type', 30)->default('consultation');
            $table->string('description', 200);
            $table->unsignedInteger('quantity')->default(1);
            $table->decimal('unit_price', 10, 2)->default(0);
            $table->decimal('line_total', 10, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('clinic_invoice_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinic_invoice_id')->constrained('clinic_invoices')->cascadeOnDelete();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('type', 20)->default('payment')->index();
            $table->string('payment_method', 30)->default('cash');
            $table->string('reference_number', 80)->nullable();
            $table->decimal('amount', 10, 2);
            $table->string('notes', 255)->nullable();
            $table->timestamp('paid_at')->useCurrent()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clinic_invoice_payments');
        Schema::dropIfExists('clinic_invoice_items');
        Schema::dropIfExists('clinic_invoices');
    }
};
