<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('normalized_phone', 20)->nullable()->after('phone')->index();
        });

        DB::table('users')
            ->whereNotNull('phone')
            ->select(['id', 'phone'])
            ->orderBy('id')
            ->chunk(200, function ($users): void {
                foreach ($users as $user) {
                    $digits = preg_replace('/\D+/', '', (string) $user->phone) ?: '';
                    if (strlen($digits) > 10) {
                        $digits = substr($digits, -10);
                    }

                    DB::table('users')
                        ->where('id', $user->id)
                        ->update(['normalized_phone' => $digits !== '' ? $digits : null]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['normalized_phone']);
            $table->dropColumn('normalized_phone');
        });
    }
};
