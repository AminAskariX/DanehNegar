<?php
declare(strict_types=1);
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up():void {
        Schema::table('organizations',fn(Blueprint $t)=>$t->string('name',200)->nullable());
        Schema::table('branches',fn(Blueprint $t)=>$t->string('name',200)->nullable());
        Schema::create('workspace_audit',function(Blueprint $t){
            if(\Illuminate\Support\Facades\DB::connection()->getDriverName()==='mysql'){$t->engine='InnoDB';$t->charset='utf8mb4';$t->collation='utf8mb4_bin';}
            $t->id();
            $t->string('organization_id',128);
            $t->string('actor_id',128);
            $t->string('action',50);
            $t->text('details');
            $t->timestamp('created_at');
            $t->foreign('organization_id')->references('id')->on('organizations');
            $t->index(['organization_id','id']);
        });
    }
    public function down():void {
        Schema::dropIfExists('workspace_audit');
        Schema::table('branches',fn(Blueprint $t)=>$t->dropColumn('name'));
        Schema::table('organizations',fn(Blueprint $t)=>$t->dropColumn('name'));
    }
};
