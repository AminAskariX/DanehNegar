<?php
declare(strict_types=1);
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
    public function up():void {
        if(DB::connection()->getDriverName()==='mysql'){\DanehNegar\Domain\MysqlSchema::apply(DB::connection()->getPdo(), '2026_12_13_000013_create_ingredient_waste');return;}
        DB::unprepared("CREATE TABLE ingredient_waste (
            organization_id TEXT NOT NULL, branch_id TEXT NOT NULL, id TEXT NOT NULL,
            ingredient_id TEXT NOT NULL, actor_id TEXT NOT NULL,
            quantity INTEGER NOT NULL CHECK(quantity BETWEEN 1 AND 9007199254740991),
            value_rial INTEGER NOT NULL CHECK(value_rial BETWEEN 0 AND 9007199254740991),
            reason TEXT NOT NULL CHECK(reason IN ('expired','spill','damage','preparation','other')),
            notes TEXT NOT NULL, created_at TEXT NOT NULL,
            PRIMARY KEY(organization_id,branch_id,id),
            FOREIGN KEY(organization_id,branch_id,ingredient_id) REFERENCES ingredients(organization_id,branch_id,id),
            FOREIGN KEY(organization_id,actor_id) REFERENCES members(organization_id,user_id)
        );
        CREATE INDEX ingredient_waste_date ON ingredient_waste(organization_id,branch_id,created_at,id)");
    }
    public function down():void {DB::statement('DROP TABLE IF EXISTS ingredient_waste');}
};
