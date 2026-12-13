<?php
declare(strict_types=1);
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
    public function up():void {
        if(DB::connection()->getDriverName()==='mysql'){\DanehNegar\Domain\MysqlSchema::apply(DB::connection()->getPdo(), '2026_12_12_000006_create_sensory_assessments');return;}
        DB::unprepared('CREATE TABLE sensory_assessments (
            organization_id TEXT NOT NULL,
            branch_id TEXT NOT NULL,
            id TEXT NOT NULL,
            batch_id TEXT NOT NULL,
            actor_id TEXT NOT NULL,
            assessment_json TEXT NOT NULL,
            created_at TEXT NOT NULL,
            PRIMARY KEY(organization_id,branch_id,id),
            FOREIGN KEY(organization_id,branch_id,batch_id) REFERENCES operations(organization_id,branch_id,id),
            FOREIGN KEY(organization_id,actor_id) REFERENCES members(organization_id,user_id)
        )');
        DB::statement('CREATE INDEX sensory_batch_idx ON sensory_assessments(organization_id,branch_id,batch_id,created_at,id)');
    }
    public function down():void { DB::statement('DROP TABLE IF EXISTS sensory_assessments'); }
};
