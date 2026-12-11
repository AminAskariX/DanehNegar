<?php
declare(strict_types=1);
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('users',function(Blueprint $table):void{
            $table->string('id',128)->primary();
            $table->string('name',200);
            $table->string('email',254)->unique();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
        });
    }
    public function down():void { Schema::dropIfExists('users'); }
};
