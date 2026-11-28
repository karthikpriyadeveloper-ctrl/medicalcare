<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 30)->nullable()->after('email');
            $table->string('role', 20)->default('patient')->after('password')->index();
            $table->date('date_of_birth')->nullable()->after('role');
            $table->string('gender', 20)->nullable()->after('date_of_birth');
            $table->string('blood_group', 10)->nullable()->after('gender');
            $table->string('avatar')->nullable()->after('blood_group');
            $table->string('emergency_contact', 100)->nullable()->after('avatar');
            $table->boolean('is_active')->default(true)->after('emergency_contact')->index();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'phone',
                'role',
                'date_of_birth',
                'gender',
                'blood_group',
                'avatar',
                'emergency_contact',
                'is_active',
            ]);
        });
    }
};
