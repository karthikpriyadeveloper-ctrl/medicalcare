<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SchemaMemo
{
    /**
     * @var array<string, bool>
     */
    private static array $tables = [];

    /**
     * @var array<string, bool>
     */
    private static array $columns = [];

    public static function hasTable(string $table, ?string $connection = null): bool
    {
        $conn = $connection ?? DB::getDefaultConnection();
        $key = "{$conn}:{$table}";

        if (! array_key_exists($key, self::$tables)) {
            $exists = Schema::connection($conn)->hasTable($table);
            if ($exists) {
                self::$tables[$key] = true;
            }

            return $exists;
        }

        return self::$tables[$key];
    }

    public static function hasColumn(string $table, string $column, ?string $connection = null): bool
    {
        $conn = $connection ?? DB::getDefaultConnection();
        $key = "{$conn}:{$table}:{$column}";

        if (! array_key_exists($key, self::$columns)) {
            $exists = Schema::connection($conn)->hasColumn($table, $column);
            if ($exists) {
                self::$columns[$key] = true;
            }

            return $exists;
        }

        return self::$columns[$key];
    }

    public static function flush(): void
    {
        self::$tables = [];
        self::$columns = [];
    }
}
