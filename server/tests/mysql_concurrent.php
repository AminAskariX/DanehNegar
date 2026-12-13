<?php
declare(strict_types=1);
require __DIR__.'/../src/InventoryMath.php';
require __DIR__.'/../src/WorkspaceAccess.php';
require __DIR__.'/../src/SqliteInventory.php';
use DanehNegar\Domain\SqliteInventory;
function check(bool $ok,string $why):void{if(!$ok)throw new RuntimeException($why);}
function connection():PDO{
    if(getenv('DN_MYSQL_TEST')!=='1')throw new RuntimeException('Disposable MySQL CI only');
    return new PDO(getenv('DN_MYSQL_DSN'),getenv('DN_MYSQL_USER'),getenv('DN_MYSQL_PASSWORD'));
}
if(($argv[1]??'')==='worker'){
    [,,$dir,$worker,$org,$op]=$argv;
    $s=new SqliteInventory(connection());
    touch($dir.'/ready-'.$worker);
    $deadline=microtime(true)+15;
    while(!is_file($dir.'/go')){check(microtime(true)<$deadline,'Gate timeout');usleep(1000);clearstatcache();}
    try{$r=$s->execute('owner',$org,'main',$op,'brew',['lot'=>'A','quantity_mg'=>70]);echo json_encode(['status'=>'ok','result'=>$r],JSON_THROW_ON_ERROR);}
    catch(RuntimeException $e){if($e->getMessage()!=='Insufficient or incompatible stock')throw $e;echo json_encode(['status'=>'insufficient']);}
    exit;
}
foreach([false,true] as $retry){
    $org=$retry?'concurrent-replay':'concurrent-competing';
    $db=connection();$s=new SqliteInventory($db);
    $db->prepare('INSERT INTO organizations (id) VALUES (?)')->execute([$org]);
    $db->prepare("INSERT INTO branches (organization_id,id) VALUES (?,'main')")->execute([$org]);
    $db->prepare("INSERT INTO members (organization_id,user_id,branch_id,role,active) VALUES (?,'owner',NULL,'owner',1)")->execute([$org]);
    $s->execute('owner',$org,'main','A','receive',['name'=>'test','kind'=>'roasted','quantity_mg'=>100,'value_rial'=>1000]);
    $dir=sys_get_temp_dir().'/dn-mysql-'.bin2hex(random_bytes(12));mkdir($dir,0700);$children=[];
    try{
        for($i=0;$i<2;$i++){
            $p=proc_open([PHP_BINARY,__FILE__,'worker',$dir,(string)$i,$org,$retry?'B':'B'.$i],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes);
            check(is_resource($p),'worker start');fclose($pipes[0]);$children[]=[$p,$pipes];
        }
        $deadline=microtime(true)+15;
        while(!is_file($dir.'/ready-0')||!is_file($dir.'/ready-1')){check(microtime(true)<$deadline,'workers not ready');usleep(1000);clearstatcache();}
        touch($dir.'/go');$results=[];
        foreach($children as $i=>[$p,$pipes]){
            stream_set_timeout($pipes[1],20);stream_set_timeout($pipes[2],20);
            $out=stream_get_contents($pipes[1]);$err=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);
            $code=proc_close($p);unset($children[$i]);check($code===0,'worker: '.$err);$results[]=json_decode($out,true,512,JSON_THROW_ON_ERROR);
        }
        $statuses=array_column($results,'status');sort($statuses);
        check($statuses===($retry?['ok','ok']:['insufficient','ok']),'Unexpected concurrent statuses');
        if($retry)check($results[0]['result']===$results[1]['result'],'Replay mismatch');
        $lot=$s->listLots('owner',$org,'main')[0];check($lot['quantity_mg']===30&&$lot['value_rial']===300,'Balance mismatch');
        $q=$db->prepare("SELECT COUNT(*) FROM movements WHERE organization_id=? AND direction='out'");$q->execute([$org]);check((int)$q->fetchColumn()===1,'Duplicate movement');
        echo $retry?"PASS MySQL concurrent replay\n":"PASS MySQL competing consumption\n";
    }finally{
        foreach($children as [$p,$pipes]){proc_terminate($p);foreach($pipes as $pipe)if(is_resource($pipe))fclose($pipe);proc_close($p);}
        foreach(glob($dir.'/*')?:[] as $f)unlink($f);rmdir($dir);
    }
}
