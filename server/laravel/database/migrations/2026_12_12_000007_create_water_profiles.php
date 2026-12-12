<?php
declare(strict_types=1);
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
    public function up():void {
        DB::unprepared('CREATE TABLE water_profiles (
            organization_id TEXT NOT NULL, branch_id TEXT NOT NULL, id TEXT NOT NULL,
            actor_id TEXT NOT NULL, profile_json TEXT NOT NULL, created_at TEXT NOT NULL,
            PRIMARY KEY(organization_id,branch_id,id),
            FOREIGN KEY(organization_id,branch_id) REFERENCES branches(organization_id,id),
            FOREIGN KEY(organization_id,actor_id) REFERENCES members(organization_id,user_id)
        )');
    }
    public function down():void {DB::statement('DROP TABLE IF EXISTS water_profiles');}
};
