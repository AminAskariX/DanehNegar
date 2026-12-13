<?php
declare(strict_types=1);
// Only used by disposable CI. Neither this script nor its synthetic receipts authorize production.
foreach(['InstanceBackup','ReleaseSwitch','ReleasePreflight','ReleaseStaging','ReleaseCompatibility'] as $c)require __DIR__.'/../src/'.$c.'.php';
use DanehNegar\Domain\InstanceBackup as B;
use DanehNegar\Domain\ReleaseSwitch as S;
use DanehNegar\Domain\ReleaseStaging as Stage;
use DanehNegar\Domain\ReleaseCompatibility as C;
function ensure(bool $ok,string $why):void{if(!$ok)throw new RuntimeException($why);}
if($argc!==7)throw new RuntimeException('Disposable switch fixture arguments required');
[, $baseline,$work,$public,$backup,$keyPath,$store]=$argv;
$receipt=json_decode(B::readFile($work.'/rehearsal.json',65536),true,32,JSON_THROW_ON_ERROR);
ensure($receipt['state']==='rehearsed-sqlite-only'&&$receipt['new_migrations']===[],'Code-only rehearsal required');
$from=$receipt['from_revision'];$to=$receipt['to_revision'];$root=$work.'/release';
$prefix='danehnegar-private/server/laravel';
$verified=Stage::check($root,$public,$from,$baseline.'/'.$prefix.'/database/migrations');
// Candidate has runtime files produced by rehearsal; caller stages a fresh copy for this script.
ensure($verified['to_revision']===$to&&$verified['package_sha256']===$receipt['package_sha256'],'Rehearsal candidate mismatch');
ensure(hash_file('sha256',$backup)===$receipt['backup_sha256'],'Rehearsal backup mismatch');
B::open(B::readFile($backup),B::readFile($keyPath,32));
C::assertCodeOnly($baseline,$root.'/candidate/tree');
mkdir($store,0700);mkdir($store.'/releases',0700);mkdir($store.'/shared',0700);
foreach([$from,$to] as $revision){$dir=$store.'/releases/'.$revision;mkdir($dir,0700);B::writeFile($dir.'/build-info.json',json_encode(['revision'=>$revision]));}
B::writeFile($store.'/shared/data','fixture');
$s=new S($store);$s->initialize($from);
$verify=function()use($root,$public,$from,$baseline,$prefix,$receipt){
    $v=Stage::check($root,$public,$from,$baseline.'/'.$prefix.'/database/migrations');
    C::assertCodeOnly($baseline,$root.'/candidate/tree');
    return $v['package_sha256']===$receipt['package_sha256'];
};
$pending=$s->begin($from,$to,0,$verify);
// This is the verified offline HTTP probe result, NOT a live readiness probe.
$s->probe($pending['generation'],fn()=>($receipt['health']??null)===['/','/up','/login']);
$state=$s->activate($pending['generation'],$verify);
ensure($state['active']===$to&&$state['previous']===$from,'Activation state mismatch');
ensure($s->serve(fn($p)=>basename($p))===$to,'Routing pointer mismatch');
ensure(file_get_contents($store.'/shared/data')==='fixture','Shared data modified');
echo "PASS isolated code-only release pointer with real signature, schema inventory and rehearsal receipt\n";
