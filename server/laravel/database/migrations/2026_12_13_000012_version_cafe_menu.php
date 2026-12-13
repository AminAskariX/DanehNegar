<?php
declare(strict_types=1);
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
    public function up():void {
        if(DB::connection()->getDriverName()==='mysql'){\DanehNegar\Domain\MysqlSchema::apply(DB::connection()->getPdo(), '2026_12_13_000012_version_cafe_menu');return;}
        DB::unprepared("CREATE TABLE cafe_menu_retirements (
            organization_id TEXT NOT NULL, branch_id TEXT NOT NULL, menu_id TEXT NOT NULL,
            successor_id TEXT, actor_id TEXT NOT NULL, created_at TEXT NOT NULL,
            PRIMARY KEY(organization_id,branch_id,menu_id),
            UNIQUE(organization_id,branch_id,successor_id),
            FOREIGN KEY(organization_id,branch_id,menu_id) REFERENCES cafe_menu(organization_id,branch_id,id),
            FOREIGN KEY(organization_id,branch_id,successor_id) REFERENCES cafe_menu(organization_id,branch_id,id),
            FOREIGN KEY(organization_id,actor_id) REFERENCES members(organization_id,user_id)
        )");
    }
    public function down():void {DB::statement('DROP TABLE IF EXISTS cafe_menu_retirements');}
};
