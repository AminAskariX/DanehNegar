<?php
declare(strict_types=1);
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up():void {
        if(DB::connection()->getDriverName()==='mysql'){\DanehNegar\Domain\MysqlSchema::apply(DB::connection()->getPdo(), '2026_12_12_000005_create_brew_recipes');return;}
        DB::unprepared('CREATE TABLE brew_recipes (
            organization_id TEXT NOT NULL,
            branch_id TEXT NOT NULL,
            source_operation_id TEXT NOT NULL,
            actor_id TEXT NOT NULL,
            title TEXT NOT NULL,
            instructions TEXT NOT NULL,
            created_at TEXT NOT NULL,
            PRIMARY KEY(organization_id,branch_id,source_operation_id),
            FOREIGN KEY(organization_id,branch_id,source_operation_id) REFERENCES brew_sessions(organization_id,branch_id,operation_id),
            FOREIGN KEY(organization_id,actor_id) REFERENCES members(organization_id,user_id)
        )');
    }
    public function down():void { DB::statement('DROP TABLE IF EXISTS brew_recipes'); }
};
