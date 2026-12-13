<?php
declare(strict_types=1);
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
    public function up():void {
        if(DB::connection()->getDriverName()==='mysql'){\DanehNegar\Domain\MysqlSchema::apply(DB::connection()->getPdo(), '2026_12_12_000010_create_cafe_orders');return;}
        DB::unprepared("CREATE TABLE cafe_orders (
            organization_id TEXT NOT NULL, branch_id TEXT NOT NULL, id TEXT NOT NULL,
            actor_id TEXT NOT NULL, request_hash TEXT NOT NULL, result_json TEXT NOT NULL, created_at TEXT NOT NULL,
            PRIMARY KEY(organization_id,branch_id,id),
            FOREIGN KEY(organization_id,branch_id,id) REFERENCES operations(organization_id,branch_id,id),
            FOREIGN KEY(organization_id,actor_id) REFERENCES members(organization_id,user_id)
        );
        CREATE INDEX cafe_orders_date ON cafe_orders(organization_id,branch_id,created_at,id)");
    }
    public function down():void {DB::statement('DROP TABLE IF EXISTS cafe_orders');}
};
