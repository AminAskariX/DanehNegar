<?php
declare(strict_types=1);
if(getenv('DN_HTTP_TEST')!=='1')throw new RuntimeException('Fixture only');
require __DIR__.'/../vendor/autoload.php';
$app=require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use DanehNegar\Domain\InstanceBackup as B;
use DanehNegar\Domain\SqliteTransfer;
use DanehNegar\Domain\SqliteInventory;
use Illuminate\Support\Facades\DB;
use App\Services\CafeManager;
function check(bool $ok,string $why):void{if(!$ok)throw new RuntimeException($why);}
function rejected(callable $f):void{try{$f();}catch(RuntimeException|PDOException $e){return;}throw new LogicException('Expected rejection');}
function emptyDb(PDO $db):void{foreach(SqliteTransfer::TABLES as $t)check((int)$db->query('SELECT COUNT(*) FROM '.$t)->fetchColumn()===0,'Destination not empty: '.$t);}
$mode=$argv[1]??'';$dir=$argv[2]??throw new RuntimeException('Private fixture directory required');
$db=DB::connection()->getPdo();
if($mode==='create'){
    $key=random_bytes(32);
    $blob=B::snapshot($db,$key);
    check(!str_contains($blob,'owner@example.test')&&!str_contains($blob,'قهوه ایران'),'Plaintext detected');
    $data=B::open($blob,$key);
    check(count($data['rows']['users'])>0&&count($data['rows']['cafe_orders'])===1,'Missing fixture rows');
    rejected(fn()=>B::open($blob,random_bytes(32)));
    $bad=$blob;$bad[strlen($bad)-1]=chr(ord($bad[strlen($bad)-1])^1);
    rejected(fn()=>B::open($bad,$key));rejected(fn()=>B::open(substr($blob,0,-1),$key));
    rejected(fn()=>B::restore($db,$blob,$key,true));
    B::writeFile($dir.'/key',$key);B::writeFile($dir.'/backup',$blob);
    rejected(fn()=>B::writeFile($dir.'/backup','overwrite'));
    check(B::readFile($dir.'/backup')===$blob,'Overwrite changed backup');
    check((fileperms($dir.'/key')&0777)===0600,'Key permissions');
    check(B::privatePath($dir.'/backup',[public_path()])===$dir.'/backup','Private path rejected');
    rejected(fn()=>B::privatePath(public_path('backup.dnb'),[public_path()]));
    chmod($dir.'/key',0644);clearstatcache(true,$dir.'/key');
    rejected(fn()=>B::readFile($dir.'/key',32));
    chmod($dir.'/key',0600);clearstatcache(true,$dir.'/key');
    echo "PASS snapshot encryption, wrong key, tamper, truncation, existing target and file protection\n";
}elseif($mode==='restore'){
    $key=B::readFile($dir.'/key',32);$blob=B::readFile($dir.'/backup');
    emptyDb($db);
    $r=B::restore($db,$blob,$key,false);check(!$r['applied']&&$r['total_rows']>20,'Verify failed');emptyDb($db);
    $data=B::open($blob,$key);
    // Late failure after users, coffee and orders have been inserted.
    $cols=$data['schema']['tables']['ingredient_waste'][0];$index=array_search('ingredient_id',$cols,true);
    $data['rows']['ingredient_waste'][0][$index]='does-not-exist';
    rejected(fn()=>B::restore($db,B::seal($data,$key),$key,true));emptyDb($db);
    $r2=B::restore($db,$blob,$key,true);check($r2['applied']&&$r['tables']===$r2['tables'],'Restore counts mismatch');
    $fresh=B::open(B::snapshot($db,$key),$key);
    check($fresh['rows']===B::open($blob,$key)['rows'],'Roundtrip rows changed');
    $s=new SqliteInventory($db);$lot=$s->listLots('other','b','main')[0];
    check($lot['name']==='قهوه ایران'&&$lot['quantity_mg']===64000&&$lot['value_rial']===640000,'Stock mismatch');
    $receipt=$s->cafeOrder('other','b','main','sale',[['menu_id'=>'latte','cups'=>2]]);
    check($receipt['coffee_cost_rial']===360000&&$receipt['ingredient_cost_rial']===200000,'Receipt mismatch');
    check(password_verify('only-for-ci-password',$db->query("SELECT password FROM users WHERE id='other'")->fetchColumn()),'Password hash mismatch');
    rejected(fn()=>B::restore($db,$blob,$key,true));
    echo "PASS restore verification, late FK rollback, exact roundtrip, receipt replay and credential preservation\n";
}else throw new RuntimeException('Unknown test mode');
