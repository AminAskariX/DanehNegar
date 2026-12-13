<?php
declare(strict_types=1);
// OFFLINE disposable VM/CI only. Do not copy this tool to a live hosting account.
foreach(['DatabaseTransaction','SqliteTransfer','InstanceBackup','ReleasePreflight','ReleaseStaging'] as $class)require __DIR__.'/../src/'.$class.'.php';
use DanehNegar\Domain\InstanceBackup as B;
use DanehNegar\Domain\ReleaseStaging as S;
use DanehNegar\Domain\SqliteTransfer as T;
function ensure(bool $ok,string $why):void{if(!$ok)throw new RuntimeException($why);}
function runPhp(string $app,array $args,array $env):void{
    // Do not inherit host DB credentials, tokens, or APP_KEY.
    $log=tmpfile();if(!$log)throw new RuntimeException('Cannot create private process log');
    $p=proc_open([PHP_BINARY,...$args],[0=>['pipe','r'],1=>$log,2=>$log],$pipes,$app,$env);
    if(!is_resource($p)){fclose($log);throw new RuntimeException('Cannot run PHP');}
    fclose($pipes[0]);$deadline=microtime(true)+120;$exit=null;
    try{
        while(true){
            $status=proc_get_status($p);
            if(!$status['running']){$exit=$status['exitcode'];break;}
            if(microtime(true)>$deadline){proc_terminate($p,9);throw new RuntimeException('Rehearsal process timed out');}
            usleep(100000);
        }
    }finally{proc_close($p);fclose($log);}
    // Logs can contain restored private values. Never include them in the receipt.
    ensure($exit===0,'Isolated application command failed');
}
function appEnv(string $app,string $db,string $workspace):array{
    return ['PATH'=>'/usr/local/bin:/usr/bin:/bin','HOME'=>$workspace,'TMPDIR'=>$workspace,'APP_ENV'=>'testing','APP_DEBUG'=>'false','APP_KEY'=>'base64:'.base64_encode(random_bytes(32)),'APP_URL'=>'http://127.0.0.1','APP_LOCALE'=>'fa','DB_CONNECTION'=>'sqlite','DB_DATABASE'=>$db,'DB_FOREIGN_KEYS'=>'true','SESSION_DRIVER'=>'array','CACHE_STORE'=>'array','QUEUE_CONNECTION'=>'sync','MAIL_MAILER'=>'array','LOG_CHANNEL'=>'stderr','APP_CONFIG_CACHE'=>$app.'/bootstrap/cache/rehearsal-config.php'];
}
function requireCleanApp(string $app):void{
    ensure(is_file($app.'/artisan')&&is_file($app.'/vendor/autoload.php')&&is_dir($app.'/database/migrations'),'Complete disposable app required');
    ensure(!file_exists($app.'/.env')&&!file_exists($app.'/.env.testing')&&!file_exists($app.'/bootstrap/cache/config.php')&&!file_exists($app.'/bootstrap/cache/rehearsal-config.php'),'Live or cached environment forbidden');
}
function schemaObjects(PDO $db):array{
    $out=[];
    foreach($db->query("SELECT type,name,tbl_name,sql FROM sqlite_master WHERE name NOT LIKE 'sqlite_%' ORDER BY type,name")->fetchAll(PDO::FETCH_ASSOC) as $row){
        $out[$row['type'].':'.$row['name']]=$row;
    }
    return $out;
}
function checkOldSchema(PDO $db,array $before):void{
    $after=schemaObjects($db);
    foreach($before as $id=>$row)ensure(isset($after[$id])&&$after[$id]===$row,'Historical schema object changed');
    $historical=array_column(array_filter($before,fn($r)=>$r['type']==='table'),'name');
    foreach(array_diff_key($after,$before) as $row)ensure($row['type']!=='trigger'||!in_array($row['tbl_name'],$historical,true),'New trigger on historical table');
}
function checkOldRows(PDO $db,array $data):array{
    $counts=[];$budget=8388608;
    foreach(T::TABLES as $table){
        [$cols,$pk]=$data['schema']['tables'][$table];
        [$actualCols,$actualPk]=T::columns($db,$table,true);
        ensure($actualPk===$pk&&!array_diff($cols,$actualCols),'Historical schema changed: '.$table);
        $q=$db->query('SELECT '.implode(',',array_map(T::quote(...),$cols)).' FROM '.T::quote($table).' ORDER BY '.implode(',',array_map(T::quote(...),$pk)));
        $i=0;
        try{while(($row=$q->fetch(PDO::FETCH_NUM))!==false){
            $row=array_map(fn($v)=>$v===null?null:(string)$v,$row);
            $budget-=strlen(json_encode($row,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE))+1;
            ensure($budget>=0&&isset($data['rows'][$table][$i])&&$row===$data['rows'][$table][$i],'Historical rows changed: '.$table);$i++;
        }}finally{$q->closeCursor();}
        ensure($i===count($data['rows'][$table]),'Historical row count changed: '.$table);
        $counts[$table]=$i;
    }
    ensure($db->query('PRAGMA integrity_check')->fetchColumn()==='ok'&&$db->query('PRAGMA foreign_key_check')->fetch()===false,'SQLite integrity failed');
    return $counts;
}
try{
    ensure(PHP_SAPI==='cli'&&$argc===8&&$argv[1]==='--isolated','Usage: rehearse_release.php --isolated BASELINE_ROOT SIGNED_STAGE PUBLIC_KEY BACKUP BACKUP_KEY NEW_PRIVATE_WORKSPACE');
    [,,$baseline,$signed,$publicKey,$backupPath,$keyPath,$work]=$argv;
    $baseline=realpath($baseline);ensure($baseline!==false,'Missing baseline');
    $app=$baseline.'/danehnegar-private/server/laravel';
    requireCleanApp($app);
    $info=json_decode(B::readFile($app.'/build-info.json',4096),true,16,JSON_THROW_ON_ERROR);
    $from=$info['revision']??'';
    ensure(is_string($from)&&preg_match('/\A[a-f0-9]{40}\z/',$from)===1,'Unknown baseline revision');
    $key=B::readFile($keyPath,32);$blob=B::readFile($backupPath);$data=B::open($blob,$key);
    $mask=umask(0077);
    ensure(!file_exists($work)&&!is_link($work)&&mkdir($work,0700),'New private workspace required');
    $work=realpath($work);ensure($work!==false,'Workspace missing');
    $root=$work.'/release';mkdir($root,0700);
    // Copy bounded signed inputs to the disposable workspace; validate the copied bytes.
    foreach(['manifest.json'=>4096,'manifest.sig'=>64,'package.zip'=>\DanehNegar\Domain\ReleasePreflight::MAX_ZIP] as $name=>$limit){
        $src=$signed.'/'.$name;
        ensure(is_file($src)&&!is_link($src)&&(fileperms($src)&0077)===0&&filesize($src)<=$limit,'Invalid signed input');
        $in=fopen($src,'rb');$out=fopen($root.'/'.$name,'xb');ensure(is_resource($in)&&is_resource($out),'Cannot copy signed input');
        try{$n=stream_copy_to_stream($in,$out,$limit+1);ensure($n!==false&&$n<=$limit&&feof($in)&&fflush($out),'Copy failed');}finally{fclose($in);fclose($out);}
    }
    $stage=S::prepare($root,$publicKey,$from,null,$app.'/database/migrations');
    S::check($root,$publicKey,$from,$app.'/database/migrations');
    $next=$root.'/candidate/tree/danehnegar-private/server/laravel';requireCleanApp($next);
    $dbPath=$work.'/rehearsal.sqlite';B::writeFile($dbPath,'');
    runPhp($app,['artisan','migrate','--force','--no-interaction'],appEnv($app,$dbPath,$work));
    $db=new PDO('sqlite:'.$dbPath,null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    B::restore($db,$blob,$key,true);checkOldRows($db,$data);$historicalSchema=schemaObjects($db);unset($db);
    $nextEnv=appEnv($next,$dbPath,$work);
    runPhp($next,['artisan','migrate','--force','--no-interaction'],$nextEnv);
    $db=new PDO('sqlite:'.$dbPath,null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    $db->exec('PRAGMA query_only=ON');checkOldSchema($db,$historicalSchema);$counts=checkOldRows($db,$data);
    $expected=[...$data['schema']['migrations'],...array_map(fn($n)=>substr($n,0,-4),$stage['migration_plan']['new_migrations'])];sort($expected,SORT_STRING);
    ensure($db->query('SELECT migration FROM migrations ORDER BY migration')->fetchAll(PDO::FETCH_COLUMN)===$expected,'Migration history mismatch');
    unset($db);
    // Boot the candidate against the disposable database and check HTTP responses.
    $probe= <<<'PHP'
require 'vendor/autoload.php';
$app=require 'bootstrap/app.php';
$app->usePublicPath(dirname(__DIR__,3).'/public_html');
$kernel=$app->make(Illuminate\Contracts\Http\Kernel::class);
foreach(['/','/up','/login'] as $path){
    $request=Illuminate\Http\Request::create($path,'GET');
    $response=$kernel->handle($request);
    if($response->getStatusCode()!==200)throw new RuntimeException('Health probe failed');
    $kernel->terminate($request,$response);
}
PHP;
    // php -r uses the working directory for relative paths; __DIR__ is not used for location.
    $probe=str_replace("dirname(__DIR__,3)","dirname(getcwd(),3)",$probe);
    runPhp($next,['-r',$probe],$nextEnv);
    // Check once more after boot: no historical business records may change.
    $db=new PDO('sqlite:'.$dbPath,null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    $db->exec('PRAGMA query_only=ON');checkOldSchema($db,$historicalSchema);ensure(checkOldRows($db,$data)===$counts,'Health probe changed historical data');
    ensure($db->query('SELECT migration FROM migrations ORDER BY migration')->fetchAll(PDO::FETCH_COLUMN)===$expected,'Migration history changed after boot');
    ensure(hash_file('sha256',$backupPath)===hash('sha256',$blob),'Source backup changed');
    $receipt=['format'=>1,'state'=>'rehearsed-sqlite-only','from_revision'=>$from,'to_revision'=>$stage['to_revision'],'package_sha256'=>$stage['package_sha256'],'backup_sha256'=>hash('sha256',$blob),'new_migrations'=>$stage['migration_plan']['new_migrations'],'historical_tables'=>count($counts),'historical_schema_objects'=>count($historicalSchema),'historical_rows'=>array_sum($counts),'health'=>['/','/up','/login'],'created_at'=>gmdate('Y-m-d\TH:i:s\Z')];
    B::writeFile($work.'/rehearsal.json',json_encode($receipt,JSON_THROW_ON_ERROR|JSON_PRETTY_PRINT));
    echo json_encode($receipt,JSON_THROW_ON_ERROR|JSON_PRETTY_PRINT)."\n";
}catch(Throwable $e){fwrite(STDERR,"Rehearsal failed. No activation authorized. Inspect private workspace; never reuse it.\n");exit(1);}
