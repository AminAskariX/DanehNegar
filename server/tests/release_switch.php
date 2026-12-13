<?php
declare(strict_types=1);
require __DIR__.'/../src/InstanceBackup.php';
require __DIR__.'/../src/ReleaseSwitch.php';
require __DIR__.'/../src/ReleaseCompatibility.php';
use DanehNegar\Domain\ReleaseSwitch as S;
use DanehNegar\Domain\InstanceBackup as B;
function check(bool $ok,string $why):void{if(!$ok)throw new LogicException($why);}
function reject(callable $f,string $reason):void{
    try{$f();}catch(RuntimeException $e){check($e->getMessage()===$reason,'Unexpected rejection: '.$e->getMessage());return;}
    throw new LogicException('Expected rejection: '.$reason);
}
if(($argv[1]??'')==='interrupt'){
    $s=new S($argv[2]);$s->begin(str_repeat('a',40),str_repeat('b',40),0,fn()=>true);exit(77);
}
$dir=sys_get_temp_dir().'/dn-switch-'.bin2hex(random_bytes(8));mkdir($dir,0700);
$a=str_repeat('a',40);$b=str_repeat('b',40);$c=str_repeat('c',40);
try{
    mkdir($dir.'/releases',0700);mkdir($dir.'/shared',0700);
    B::writeFile($dir.'/shared/data','historical-record');
    foreach([$a,$b,$c] as $revision){$p=$dir.'/releases/'.$revision;mkdir($p,0700);B::writeFile($p.'/build-info.json',json_encode(['revision'=>$revision]));}
    $s=new S($dir);check($s->initialize($a)['active']===$a,'Initialize');
    reject(fn()=>$s->initialize($a),'Already initialized');
    check($s->serve(fn($p)=>basename($p))===$a,'Initial route');
    reject(fn()=>$s->begin($a,$b,0,fn()=>false),'Release verification rejected');
    check($s->status()['generation']===0,'Failed verification changed state');
    $s->serve(function()use($s,$a,$b){reject(fn()=>$s->begin($a,$b,0,fn()=>true),'Release switch busy');});
    $proc=proc_open([PHP_BINARY,__FILE__,'interrupt',$dir],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes);
    check(is_resource($proc),'Child start');fclose($pipes[0]);fclose($pipes[1]);fclose($pipes[2]);check(proc_close($proc)===77,'Child exit');
    $s=new S($dir);$state=$s->status();check($state['phase']==='pending'&&$state['active']===$a,'Interrupted state not retained');
    reject(fn()=>$s->serve(fn()=>null),'Maintenance required');
    reject(fn()=>$s->activate(1,fn()=>true),'Verified candidate required');
    reject(fn()=>$s->probe(1,fn()=>false),'Candidate health rejected');
    check($s->abort(1)['active']===$a,'Abort failed');
    check($s->serve(fn($p)=>basename($p))===$a,'Old release not reopened');
    reject(fn()=>$s->begin($a,$b,0,fn()=>true),'Stale or busy release state');
    $pending=$s->begin($a,$b,2,fn()=>true);check($pending['generation']===3,'Generation');
    $s->probe(3,fn($p)=>basename($p)===$b);
    reject(fn()=>$s->serve(fn()=>null),'Maintenance required');
    reject(fn()=>$s->activate(3,fn()=>false),'Final verification rejected');
    $s->abort(3);
    $s->begin($a,$b,4,fn()=>true);$s->probe(5,fn()=>true);
    $active=$s->activate(5,fn()=>true);
    check($active['active']===$b&&$active['previous']===$a&&$active['generation']===6,'Pointer publication');
    check($s->serve(fn($p)=>basename($p))===$b,'New release not selected');
    check($s->servePublishedAsset($a,fn($p)=>basename($p))===$a,'Previous static version unavailable');
    reject(fn()=>$s->servePublishedAsset($c,fn()=>null),'Asset revision unavailable');
    reject(fn()=>$s->abort(5),'No matching interrupted activation');
    check(file_get_contents($dir.'/shared/data')==='historical-record','Shared data changed');
    check(is_dir($dir.'/releases/'.$a),'Previous release removed');
    $s->begin($b,$c,6,fn()=>true);
    $s->abort(7);check($s->status()['active']===$b&&$s->status()['previous']===$a,'Later abort changed previous');
    $prefix='/danehnegar-private/server';
    $x=$dir.'/schema-a';$y=$dir.'/schema-b';
    foreach([$x,$y] as $tree){mkdir($tree.$prefix.'/database/mysql',0700,true);mkdir($tree.$prefix.'/laravel/database/migrations',0700,true);B::writeFile($tree.$prefix.'/database/mysql/core.sql','CREATE TABLE test(id INT);');B::writeFile($tree.$prefix.'/laravel/database/migrations/2026_12_14_000000_fixture.php','<?php // fixture');}
    \DanehNegar\Domain\ReleaseCompatibility::assertCodeOnly($x,$y);
    file_put_contents($y.$prefix.'/database/mysql/core.sql','changed');
    reject(fn()=>\DanehNegar\Domain\ReleaseCompatibility::assertCodeOnly($x,$y),'Schema-changing release requires a separate upgrade path');
    echo "PASS release pointer, exclusive lease, interruption recovery, health gate, pre-traffic rollback and SQL schema gate\n";
}finally{
    $it=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::CHILD_FIRST);
    foreach($it as $e){if($e->isDir())rmdir($e->getPathname());else unlink($e->getPathname());}rmdir($dir);
}
