<?php
declare(strict_types=1);
require __DIR__.'/../src/ReleasePreflight.php';
require __DIR__.'/../src/ReleaseStaging.php';
require __DIR__.'/../src/InstanceBackup.php';
use DanehNegar\Domain\ReleaseStaging;
if($argc!==4)throw new RuntimeException('Usage: stage_fixture.php private-stage public-key from-revision');
$r=ReleaseStaging::prepare($argv[1],$argv[2],$argv[3]);
$root=$argv[1].'/candidate';
if($r['state']!=='staged-not-active'||!is_file($root.'/tree/public_html/index.php'))throw new RuntimeException('Staging failed');
$files=json_decode(file_get_contents($root.'/files.json'),true,512,JSON_THROW_ON_ERROR);
foreach($files as $name=>$meta){
    $p=$root.'/tree/'.$name;
    if(!is_file($p)||is_link($p)||filesize($p)!==$meta['bytes']||hash_file('sha256',$p)!==$meta['sha256'])throw new RuntimeException('Extracted file mismatch');
}
try{ReleaseStaging::prepare($argv[1],$argv[2],$argv[3]);throw new LogicException('Duplicate staging accepted');}
catch(RuntimeException $e){if($e->getMessage()!=='Candidate already exists')throw $e;}
if(ReleaseStaging::check($argv[1],$argv[2],$argv[3])!==$r)throw new RuntimeException('Candidate recheck mismatch');
$migrations=$root.'/tree/danehnegar-private/server/laravel/database/migrations';
$copy=$argv[1].'/migration-fixture';mkdir($copy,0700);
foreach(glob($migrations.'/*.php') as $p)copy($p,$copy.'/'.basename($p));
$plan=ReleaseStaging::migrationPlan($migrations,$copy);
if($plan['new_migrations']!==[])throw new RuntimeException('Identical migration plan differs');
$next=$copy.'/2099_01_01_000000_fixture.php';file_put_contents($next,'<?php // fixture');
if(!ReleaseStaging::migrationPlan($migrations,$copy)['requires_rehearsal'])throw new RuntimeException('New migration missed');
$original=glob($copy.'/2026*.php')[0];
file_put_contents($original,'changed',FILE_APPEND);
try{ReleaseStaging::migrationPlan($migrations,$copy);throw new LogicException('Changed migration accepted');}
catch(RuntimeException $e){if($e->getMessage()!=='Historical migration changed or removed')throw $e;}
unlink($original);
try{ReleaseStaging::migrationPlan($migrations,$copy);throw new LogicException('Removed migration accepted');}
catch(RuntimeException $e){if($e->getMessage()!=='Historical migration changed or removed')throw $e;}
echo "PASS real package private staging, exact inventory and append-only migration plan\n";
