<?php
declare(strict_types=1);
require __DIR__.'/../vendor/autoload.php';
$app=require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;
use App\Services\ServiceTransaction;
$connection=DB::connection();
if($connection->table('organizations')->where('id','transaction-test')->exists())throw new RuntimeException('Fixture must not exist');
ServiceTransaction::begin($connection,true,'transaction-test');
if($connection->getDriverName()==='mysql'&&$connection->transactionLevel()!==1)throw new RuntimeException('Laravel transaction not tracked');
try{
    $connection->table('organizations')->insert(['id'=>'transaction-test']);
    if($connection->getDriverName()==='mysql'){
        try{ServiceTransaction::begin($connection,true,'transaction-test');throw new LogicException('Nested transaction accepted');}
        catch(RuntimeException $e){if($e->getMessage()!=='Nested service transaction is not supported')throw $e;}
    }
}finally{ServiceTransaction::rollback($connection);}
if($connection->transactionLevel()!==0||$connection->table('organizations')->where('id','transaction-test')->exists())throw new RuntimeException('Rollback failed');
echo "PASS Laravel service transaction tracking and rollback\n";
