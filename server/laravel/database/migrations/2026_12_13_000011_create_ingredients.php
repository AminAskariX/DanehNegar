<?php
declare(strict_types=1);
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
    public function up():void {
        if(DB::connection()->getDriverName()==='mysql'){\DanehNegar\Domain\MysqlSchema::apply(DB::connection()->getPdo(), '2026_12_13_000011_create_ingredients');return;}
        DB::unprepared("CREATE TABLE ingredients (
            organization_id TEXT NOT NULL, branch_id TEXT NOT NULL, id TEXT NOT NULL,
            name TEXT NOT NULL, unit TEXT NOT NULL CHECK(unit IN ('g','ml','piece')),
            quantity INTEGER NOT NULL CHECK(quantity BETWEEN 0 AND 9007199254740991),
            value_rial INTEGER NOT NULL CHECK(value_rial BETWEEN 0 AND 9007199254740991),
            CHECK(quantity > 0 OR value_rial = 0),
            PRIMARY KEY(organization_id,branch_id,id),
            FOREIGN KEY(organization_id,branch_id) REFERENCES branches(organization_id,id)
        );
        CREATE TABLE ingredient_receipts (
            organization_id TEXT NOT NULL, branch_id TEXT NOT NULL, id TEXT NOT NULL,
            ingredient_id TEXT NOT NULL, actor_id TEXT NOT NULL, quantity INTEGER NOT NULL CHECK(quantity > 0),
            value_rial INTEGER NOT NULL CHECK(value_rial >= 0), created_at TEXT NOT NULL,
            PRIMARY KEY(organization_id,branch_id,id),
            FOREIGN KEY(organization_id,branch_id,ingredient_id) REFERENCES ingredients(organization_id,branch_id,id),
            FOREIGN KEY(organization_id,actor_id) REFERENCES members(organization_id,user_id)
        );
        CREATE TABLE cafe_menu_ingredients (
            organization_id TEXT NOT NULL, branch_id TEXT NOT NULL, menu_id TEXT NOT NULL,
            ingredient_id TEXT NOT NULL, quantity INTEGER NOT NULL CHECK(quantity BETWEEN 1 AND 9007199254740991),
            PRIMARY KEY(organization_id,branch_id,menu_id,ingredient_id),
            FOREIGN KEY(organization_id,branch_id,menu_id) REFERENCES cafe_menu(organization_id,branch_id,id),
            FOREIGN KEY(organization_id,branch_id,ingredient_id) REFERENCES ingredients(organization_id,branch_id,id)
        );
        CREATE TABLE ingredient_consumption (
            organization_id TEXT NOT NULL, branch_id TEXT NOT NULL, order_id TEXT NOT NULL,
            ingredient_id TEXT NOT NULL, quantity INTEGER NOT NULL CHECK(quantity > 0), value_rial INTEGER NOT NULL CHECK(value_rial >= 0),
            PRIMARY KEY(organization_id,branch_id,order_id,ingredient_id),
            FOREIGN KEY(organization_id,branch_id,order_id) REFERENCES cafe_orders(organization_id,branch_id,id),
            FOREIGN KEY(organization_id,branch_id,ingredient_id) REFERENCES ingredients(organization_id,branch_id,id)
        )");
    }
    public function down():void {
        foreach(['ingredient_consumption','cafe_menu_ingredients','ingredient_receipts','ingredients'] as $table)DB::statement("DROP TABLE IF EXISTS ".$table);
    }
};
