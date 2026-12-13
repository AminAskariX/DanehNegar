<?php
declare(strict_types=1);
require __DIR__.'/../src/InventoryMath.php';
require __DIR__.'/../src/WorkspaceAccess.php';
require __DIR__.'/../src/SqliteInventory.php';
use DanehNegar\Domain\SqliteInventory;
function eq(mixed $a,mixed $b):void{if($a!==$b)throw new RuntimeException('Expected '.var_export($b,true).', got '.var_export($a,true));}
function denied(callable $fn):void{try{$fn();}catch(RuntimeException|InvalidArgumentException $e){return;}throw new RuntimeException('Expected rejection');}
if(getenv('DN_MYSQL_TEST')!=='1')throw new RuntimeException('Disposable MySQL CI database required');
$db=new PDO(getenv('DN_MYSQL_DSN'),getenv('DN_MYSQL_USER'),getenv('DN_MYSQL_PASSWORD'));
if((int)$db->query('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE()')->fetchColumn()!==0)throw new RuntimeException('Database must be empty');
$s=new SqliteInventory($db);
foreach(explode(';',file_get_contents(__DIR__.'/../database/mysql-core.sql')) as $sql)if(trim($sql)!=='')$db->exec($sql);
$db->exec("INSERT INTO organizations VALUES ('a'),('b')");
$db->exec("INSERT INTO branches VALUES ('a','main'),('a','west'),('b','main')");
$db->exec("INSERT INTO members VALUES ('a','owner',NULL,'owner',1),('a','barista','main','barista',1),('a','viewer','main','viewer',1),('b','owner',NULL,'owner',1)");
$run=fn($id,$action,$p)=>$s->execute('owner','a','main',$id,$action,$p);
$stock=fn()=>array_column($s->listLots('owner','a','main'),null,'id');
$tests=[
'atomic receipt and retry'=>function()use($run,$stock){$p=['name'=>'اتیوپی','kind'=>'green','quantity_mg'=>60000000,'value_rial'=>300000000];eq($run('A','receive',$p),$run('A','receive',array_reverse($p,true)));eq(count($stock()),1);denied(fn()=>$run('A','receive',array_replace($p,['value_rial'=>1])));},
'roast and cost preservation'=>function()use($run,$stock){eq($run('B','roast',['name'=>'رست','lot'=>'A','input_mg'=>10000000,'output_mg'=>8400000,'extra_rial'=>2000000])['value_rial'],52000000);eq($stock()['A']['quantity_mg'],50000000);},
'partial blend rollback'=>function()use($run,$stock,$db){$run('D','receive',['name'=>'برزیل','kind'=>'roasted','quantity_mg'=>10000000,'value_rial'=>40000000]);$before=$stock();denied(fn()=>$run('FAIL','blend',['name'=>'ترکیب','extra_rial'=>0,'components'=>[['lot'=>'B','quantity_mg'=>1000],['lot'=>'D','quantity_mg'=>10000001]]]));eq($stock(),$before);eq((int)$db->query("SELECT count(*) FROM operations WHERE id='FAIL'")->fetchColumn(),0);},
'blend and exact retry'=>function()use($run,$stock){$p=['name'=>'ترکیب','extra_rial'=>1000000,'components'=>[['lot'=>'B','quantity_mg'=>4200000],['lot'=>'D','quantity_mg'=>5000000]]];$r=$run('E','blend',$p);eq($r['value_rial'],47000000);eq($r['quantity_mg'],9200000);$p['components']=array_reverse($p['components']);eq($run('E','blend',$p),$r);eq($stock()['D']['quantity_mg'],5000000);},
'fractional gram brew and duplicate actor'=>function()use($s,$stock){$p=['lot'=>'E','quantity_mg'=>18500];$r=$s->execute('barista','a','main','F','brew',$p);eq($r['quantity_mg'],18500);eq($stock()['E']['quantity_mg'],9181500);denied(fn()=>$s->execute('owner','a','main','F','brew',$p));},
'tenant and branch boundaries'=>function()use($s){eq($s->listLots('owner','b','main'),[]);eq($s->listLots('owner','a','west'),[]);denied(fn()=>$s->listLots('barista','a','west'));denied(fn()=>$s->execute('owner','b','main','G','waste',['lot'=>'E','quantity_mg'=>1]));denied(fn()=>$s->execute('viewer','a','main','G','brew',['lot'=>'E','quantity_mg'=>1]));denied(fn()=>$s->execute('barista','a','main','G','receive',['name'=>'x','kind'=>'green','quantity_mg'=>1,'value_rial'=>1]));},
'no negative stock and journal conservation'=>function()use($run,$stock,$db){$before=$stock();denied(fn()=>$run('Z','waste',['lot'=>'E','quantity_mg'=>999999999]));eq($stock(),$before);$r=$run('H','waste',['lot'=>'E','quantity_mg'=>$before['E']['quantity_mg']]);eq($stock()['E']['quantity_mg'],0);eq($stock()['E']['value_rial'],0);eq((int)$db->query("SELECT count(*) FROM movements WHERE operation_id='E'")->fetchColumn(),3);eq(array_sum(array_column($stock(),'value_rial'))+ $r['value_rial']+(int)$db->query("SELECT value_rial FROM movements WHERE operation_id='F'")->fetchColumn(),343000000);}
];
foreach($tests as $name=>$test){$test();echo "PASS $name\n";}
echo count($tests)." MySQL integration tests passed\n";
