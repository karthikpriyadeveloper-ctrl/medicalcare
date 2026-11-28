<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clinic_instances', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 160);
            $table->string('domain', 180)->unique();
            $table->string('admin_email', 150);
            $table->string('status', 25)->default('provisioning')->index();
            $table->string('db_driver', 20)->default('mysql');
            $table->string('db_host', 120)->default('127.0.0.1');
            $table->string('db_port', 10)->default('3306');
            $table->string('db_database', 120);
            $table->string('db_username', 120);
            $table->text('db_password')->nullable();
            $table->text('app_key')->nullable();
            $table->string('storage_path', 255);
            $table->string('env_path', 255)->nullable();
            $table->string('nginx_config_path', 255)->nullable();
            $table->timestamp('provisioned_at')->nullable();
            $table->timestamp('last_backup_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('clinic_backups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinic_instance_id')->nullable()->constrained('clinic_instances')->cascadeOnDelete();
            $table->string('clinic_code', 40)->index();
            $table->string('disk', 40)->default('local');
            $table->string('file_path', 255);
            $table->unsignedBigInteger('size_bytes')->default(0);
            $table->string('checksum_sha256', 64)->nullable();
            $table->string('status', 25)->default('completed')->index();
            $table->foreignId('triggered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('notes', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clinic_backups');
        Schema::dropIfExists('clinic_instances');
    }
};
