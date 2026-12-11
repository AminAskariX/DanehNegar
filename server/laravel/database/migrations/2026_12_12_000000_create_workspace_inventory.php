<?php
declare(strict_types=1);
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'sqlite') {
            throw new RuntimeException('This reference migration supports SQLite only.');
        }
        $sql = file_get_contents(__DIR__.'/../../../database/sqlite.sql');
        if ($sql === false) throw new RuntimeException('Inventory schema missing');
        // SQLite driver enables FK constraints on the connection before migration.
        DB::unprepared($sql);
    }

    public function down(): void
    {
        foreach (['movements','operations','lots','members','branches','organizations'] as $table) {
            DB::statement('DROP TABLE IF EXISTS '.$table);
        }
    }
};
