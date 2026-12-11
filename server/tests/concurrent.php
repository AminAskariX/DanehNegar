<?php
declare(strict_types=1);
require __DIR__.'/../src/InventoryMath.php';
require __DIR__.'/../src/WorkspaceAccess.php';
require __DIR__.'/../src/SqliteInventory.php';
use DanehNegar\Domain\SqliteInventory;

function check(bool $value,string $message):void{
    if(!$value)throw new RuntimeException($message);
}
if(($argv[1]??'')==='worker'){
    [$script,$mode,$dir,$worker,$op,$qty]=$argv;
    try{
        $store=new SqliteInventory(new PDO('sqlite:'.$dir.'/db.sqlite'));
        touch($dir.'/ready-'.$worker);
        $deadline=microtime(true)+10;
        while(!is_file($dir.'/go')){
            if(microtime(true)>$deadline)throw new RuntimeException('Gate timeout');
            usleep(1000);
            clearstatcache();
        }
        try{
            $r=$store->execute('owner','a','main',$op,'brew',['lot'=>'A','quantity_mg'=>(int)$qty]);
            echo json_encode(['status'=>'ok','result'=>$r],JSON_THROW_ON_ERROR);
        }catch(RuntimeException $e){
            if($e->getMessage()!=='Insufficient or incompatible stock')throw $e;
            echo json_encode(['status'=>'insufficient'],JSON_THROW_ON_ERROR);
        }
        exit(0);
    }catch(Throwable $e){fwrite(STDERR,$e->getMessage());exit(1);}
}
function scenario(bool $retry):void{
    $dir=sys_get_temp_dir().'/dn-concurrency-'.bin2hex(random_bytes(12));
    mkdir($dir,0700);
    $children=[];
    try{
        $db=new PDO('sqlite:'.$dir.'/db.sqlite');
        $store=new SqliteInventory($db);
        $db->exec(file_get_contents(__DIR__.'/../database/sqlite.sql'));
        $db->exec("INSERT INTO organizations VALUES ('a'); INSERT INTO branches VALUES ('a','main'); INSERT INTO members VALUES ('a','owner',NULL,'owner',1)");
        $store->execute('owner','a','main','A','receive',['name'=>'test','kind'=>'roasted','quantity_mg'=>100,'value_rial'=>1000]);
        for($i=0;$i<2;$i++){
            $op=$retry?'B':('B'.$i);
            $pipes=[];
            $p=proc_open([PHP_BINARY,__FILE__,'worker',$dir,(string)$i,$op,'70'],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes);
            check(is_resource($p),'Worker failed to start');
            fclose($pipes[0]);$children[]=[$p,$pipes];
        }
        $deadline=microtime(true)+10;
        while(!is_file($dir.'/ready-0')||!is_file($dir.'/ready-1')){
            check(microtime(true)<$deadline,'Workers failed to become ready');
            usleep(1000);clearstatcache();
        }
        touch($dir.'/go');
        $answers=[];
        foreach($children as $i=>[$p,$pipes]){
            stream_set_timeout($pipes[1],15);stream_set_timeout($pipes[2],15);
            $out=stream_get_contents($pipes[1]);$err=stream_get_contents($pipes[2]);
            fclose($pipes[1]);fclose($pipes[2]);
            $code=proc_close($p);unset($children[$i]);
            check($code===0,'Worker error: '.$err);
            $answers[]=json_decode($out,true,512,JSON_THROW_ON_ERROR);
        }
        $statuses=array_column($answers,'status');sort($statuses);
        check($statuses===($retry?['ok','ok']:['insufficient','ok']),'Unexpected results');
        if($retry)check($answers[0]['result']===$answers[1]['result'],'Replay must return same result');
        $lot=$store->listLots('owner','a','main')[0];
        check((int)$lot['quantity_mg']===30 && (int)$lot['value_rial']===300,'Balance mismatch');
        check((int)$db->query("SELECT count(*) FROM operations WHERE action='brew'")->fetchColumn()===1,'Only one operation may commit');
        check((int)$db->query("SELECT count(*) FROM movements WHERE direction='out'")->fetchColumn()===1,'Only one movement may commit');
        echo $retry?"PASS concurrent identical retry\n":"PASS concurrent competing consumption\n";
    }finally{
        foreach($children as [$p,$pipes]){
            proc_terminate($p);foreach($pipes as $pipe)if(is_resource($pipe))fclose($pipe);proc_close($p);
        }
        unset($store,$db);
        foreach(glob($dir.'/*')?:[] as $file)unlink($file);
        rmdir($dir);
    }
}
scenario(false);scenario(true);
