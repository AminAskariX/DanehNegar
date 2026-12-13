<?php
declare(strict_types=1);
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up():void {
        if(DB::connection()->getDriverName()==='mysql'){\DanehNegar\Domain\MysqlSchema::apply(DB::connection()->getPdo(), '2026_12_12_000004_create_brew_sessions');return;}
        DB::unprepared('CREATE TABLE brew_sessions (
            organization_id TEXT NOT NULL,
            branch_id TEXT NOT NULL,
            operation_id TEXT NOT NULL,
            actor_id TEXT NOT NULL,
            measurements_json TEXT NOT NULL,
            created_at TEXT NOT NULL,
            PRIMARY KEY(organization_id,branch_id,operation_id),
            FOREIGN KEY(organization_id,branch_id,operation_id) REFERENCES operations(organization_id,branch_id,id),
            FOREIGN KEY(organization_id,actor_id) REFERENCES members(organization_id,user_id)
        )');
    }
    public function down():void { DB::statement("DROP TABLE IF EXISTS brew_sessions"); }
};
