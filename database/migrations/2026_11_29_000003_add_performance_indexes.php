<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add composite indexes on frequently queried clinical, notification, billing, and inventory columns.
     * Strictly additive and safe for live TiDB Cloud databases.
     */
    public function up(): void
    {
        $this->addIndexIfMissing('notifications', ['notifiable_type', 'notifiable_id', 'read_at'], 'idx_notifications_unread');
        $this->addIndexIfMissing('patient_visits', ['payment_status', 'visit_date'], 'idx_visits_payment_date');
        $this->addIndexIfMissing('patient_visits', ['queue_status', 'nurse_notified_at'], 'idx_visits_queue_notified');
        $this->addIndexIfMissing('doctor_orders', ['status', 'completed_at'], 'idx_doctor_orders_status_completed');
        $this->addIndexIfMissing('lab_orders', ['status', 'completed_at'], 'idx_lab_orders_status_completed');
        $this->addIndexIfMissing('pharmacy_batches', ['expiry_date', 'quantity_available'], 'idx_batches_expiry_qty');
        $this->addIndexIfMissing('products', ['stock_quantity'], 'idx_products_stock_qty');
    }

    /**
     * Reverse the added indexes cleanly without affecting any live data.
     */
    public function down(): void
    {
        $this->dropIndexIfExists('products', 'idx_products_stock_qty');
        $this->dropIndexIfExists('pharmacy_batches', 'idx_batches_expiry_qty');
        $this->dropIndexIfExists('lab_orders', 'idx_lab_orders_status_completed');
        $this->dropIndexIfExists('doctor_orders', 'idx_doctor_orders_status_completed');
        $this->dropIndexIfExists('patient_visits', 'idx_visits_queue_notified');
        $this->dropIndexIfExists('patient_visits', 'idx_visits_payment_date');
        $this->dropIndexIfExists('notifications', 'idx_notifications_unread');
    }

    /**
     * @param  list<string>  $columns
     */
    private function addIndexIfMissing(string $table, array $columns, string $indexName): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }

        foreach ($columns as $column) {
            if (! Schema::hasColumn($table, $column)) {
                return;
            }
        }

        $existingIndexes = array_column(Schema::getIndexes($table), 'name');
        if (in_array($indexName, $existingIndexes, true)) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($columns, $indexName): void {
            $blueprint->index($columns, $indexName);
        });
    }

    private function dropIndexIfExists(string $table, string $indexName): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }

        $existingIndexes = array_column(Schema::getIndexes($table), 'name');
        if (! in_array($indexName, $existingIndexes, true)) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($indexName): void {
            $blueprint->dropIndex($indexName);
        });
    }
};
