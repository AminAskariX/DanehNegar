<?php
declare(strict_types=1);
require __DIR__.'/../src/ReleasePreflight.php';
use DanehNegar\Domain\ReleasePreflight as R;
$dir=sys_get_temp_dir().'/dn-release-'.bin2hex(random_bytes(8));mkdir($dir,0700);
$from=str_repeat('a',40);$to=str_repeat('b',40);$now=1700000000;
$pair=sodium_crypto_sign_keypair();$secret=sodium_crypto_sign_secretkey($pair);
function put(string $path,string $s):void{file_put_contents($path,$s);chmod($path,0600);}
function rejected(callable $f):void{try{$f();}catch(RuntimeException|JsonException $e){return;}throw new LogicException('Expected rejection');}
function zipFixture(string $p,string $to,?string $extra=null):void{
    $z=new ZipArchive();if($z->open($p,ZipArchive::CREATE|ZipArchive::OVERWRITE)!==true)throw new RuntimeException('Fixture failed');
    $prefix='danehnegar-private/server/laravel/';
    foreach(['public_html/index.php'=>'fixture','public_html/build/manifest.json'=>'{}',$prefix.'vendor/autoload.php'=>'fixture',$prefix.'build-info.json'=>json_encode(['revision'=>$to,'channel'=>'preview'])] as $n=>$v)$z->addFromString($n,$v);
    if($extra!==null)$z->addFromString($extra,'bad');
    $z->close();chmod($p,0600);clearstatcache(true,$p);
}
function signFixture(string $d,array $m,string $secret):void{$raw=json_encode($m,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES);put($d.'/manifest.json',$raw);put($d.'/manifest.sig',sodium_crypto_sign_detached($raw,$secret));}
try{
    $key=$dir.'/key';put($key,bin2hex(sodium_crypto_sign_publickey($pair)));
    $path=$dir.'/package.zip';zipFixture($path,$to);
    $make=fn()=>R::manifest($from,$to,filesize($path),hash_file('sha256',$path),$now-1,$now+3600);
    $m=$make();signFixture($dir,$m,$secret);
    $check=fn()=>R::verify($dir,$key,$from,$now);
    if($check()['to_revision']!==$to)throw new LogicException('Valid fixture rejected');
    rejected(fn()=>R::verify($dir,$key,$to,$now));
    rejected(fn()=>R::verify($dir,$key,$from,$now+3601));
    put($dir.'/manifest.sig',random_bytes(64));rejected($check);
    signFixture($dir,$m,$secret);put($dir.'/manifest.json',file_get_contents($dir.'/manifest.json').' ');rejected($check);
    signFixture($dir,$m,$secret);file_put_contents($path,'x',FILE_APPEND);rejected($check);
    zipFixture($path,str_repeat('c',40));signFixture($dir,$make(),$secret);rejected($check);
    foreach(['../escape','public_html/.env','danehnegar-private/server/laravel/storage/logs/leak'] as $bad){
        zipFixture($path,$to,$bad);signFixture($dir,$make(),$secret);rejected($check);
    }
    zipFixture($path,$to);signFixture($dir,$make(),$secret);
    chmod($key,0644);rejected($check);chmod($key,0600);
    put($key,bin2hex(sodium_crypto_sign_publickey(sodium_crypto_sign_keypair())));rejected($check);
    echo "PASS signed release, tamper, wrong revision/key, expiry, traversal and private runtime data rejection\n";
}finally{foreach(glob($dir.'/*')?:[] as $p)unlink($p);rmdir($dir);}
