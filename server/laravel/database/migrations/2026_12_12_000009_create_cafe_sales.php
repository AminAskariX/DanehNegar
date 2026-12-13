<?php
declare(strict_types=1);
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
    public function up():void {
        if(DB::connection()->getDriverName()==='mysql'){\DanehNegar\Domain\MysqlSchema::apply(DB::connection()->getPdo(), '2026_12_12_000009_create_cafe_sales');return;}
        DB::unprepared("CREATE TABLE cafe_menu (
            organization_id TEXT NOT NULL, branch_id TEXT NOT NULL, id TEXT NOT NULL,
            actor_id TEXT NOT NULL, name TEXT NOT NULL, lot_id TEXT NOT NULL,
            dose_mg INTEGER NOT NULL CHECK(dose_mg BETWEEN 1 AND 1000000),
            price_rial INTEGER NOT NULL CHECK(price_rial BETWEEN 0 AND 9007199254740991),
            extra_rial INTEGER NOT NULL CHECK(extra_rial BETWEEN 0 AND 9007199254740991),
            created_at TEXT NOT NULL, PRIMARY KEY(organization_id,branch_id,id),
            FOREIGN KEY(organization_id,branch_id,lot_id) REFERENCES lots(organization_id,branch_id,id),
            FOREIGN KEY(organization_id,actor_id) REFERENCES members(organization_id,user_id)
        );
        CREATE TABLE cafe_sales (
            organization_id TEXT NOT NULL, branch_id TEXT NOT NULL, id TEXT NOT NULL,
            menu_id TEXT NOT NULL, actor_id TEXT NOT NULL, cups INTEGER NOT NULL CHECK(cups BETWEEN 1 AND 1000),
            result_json TEXT NOT NULL, created_at TEXT NOT NULL, PRIMARY KEY(organization_id,branch_id,id),
            FOREIGN KEY(organization_id,branch_id,id) REFERENCES operations(organization_id,branch_id,id),
            FOREIGN KEY(organization_id,branch_id,menu_id) REFERENCES cafe_menu(organization_id,branch_id,id)
        )");
    }
    public function down():void {DB::statement('DROP TABLE IF EXISTS cafe_sales');DB::statement('DROP TABLE IF EXISTS cafe_menu');}
};
