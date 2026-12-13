<?php
declare(strict_types=1);
require __DIR__.'/../src/EditionPolicy.php';
use DanehNegar\Domain\EditionPolicy as E;
function ok(bool $v):void{if(!$v)throw new RuntimeException('Edition policy assertion failed');}
$local=['HTTP_HOST'=>'localhost:8000','REMOTE_ADDR'=>'127.0.0.1','SERVER_ADDR'=>'127.0.0.1'];
ok(E::local($local));ok(E::local(['HTTP_HOST'=>'[::1]:8000','REMOTE_ADDR'=>'::1']));
foreach([['HTTP_HOST'=>'coffee.example'],['REMOTE_ADDR'=>'192.168.1.1'],['SERVER_ADDR'=>'10.0.0.2'],['HTTP_X_FORWARDED_FOR'=>'127.0.0.1'],['HTTP_FORWARDED'=>'for=127.0.0.1'],['HTTP_HOST'=>'localhost.example'],['HTTP_HOST'=>'127.0.0.1@evil.test']] as $bad)ok(!E::local(array_replace($local,$bad)));
$pair=sodium_crypto_sign_keypair();$secret=sodium_crypto_sign_secretkey($pair);$key=bin2hex(sodium_crypto_sign_publickey($pair));$now=1800000000;
$p=['format'=>1,'product'=>'DanehNegar','edition'=>'owner-commercial','host'=>'coffee.example','license_id'=>str_repeat('a',32),'not_before'=>$now-1,'expires_at'=>$now+3600];
$json=json_encode($p,JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);$sig=sodium_crypto_sign_detached($json,$secret);
$server=['HTTP_HOST'=>'coffee.example','HTTPS'=>'on','REMOTE_ADDR'=>'203.0.113.1'];
ok(E::verifyPermit($json,$sig,$key,$server,$now));
ok(!E::verifyPermit($json,$sig,$key,array_replace($server,['HTTP_HOST'=>'other.example']),$now));
ok(!E::verifyPermit($json,$sig,$key,array_replace($server,['HTTPS'=>'off']),$now));
ok(!E::verifyPermit($json,$sig,$key,$server,$now+3600));
ok(!E::verifyPermit($json.' ',$sig,$key,$server,$now));
ok(!E::verifyPermit($json,$sig,str_repeat('0',64),$server,$now));
ok(!E::allowed($server,__DIR__));
$dir=sys_get_temp_dir().'/dn-permit-'.bin2hex(random_bytes(8));mkdir($dir,0700);mkdir($dir.'/permit',0700);
try{
    $run=static function(array $args):int{
        $p=proc_open([PHP_BINARY,__DIR__.'/../deploy/issue_deployment.php',...$args],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes);
        if(!is_resource($p))throw new RuntimeException('Cannot run permit utility');
        fclose($pipes[0]);stream_get_contents($pipes[1]);fclose($pipes[1]);stream_get_contents($pipes[2]);fclose($pipes[2]);return proc_close($p);
    };
    ok($run(['keygen',$dir.'/owner.secret',$dir.'/owner.public'])===0);
    ok($run(['issue',$dir.'/owner.secret',$dir.'/owner.public','coffee.example','30',$dir.'/permit'])===0);
    $issued=file_get_contents($dir.'/permit/deployment.json');$signature=file_get_contents($dir.'/permit/deployment.sig');$pub=file_get_contents($dir.'/owner.public');
    ok(E::verifyPermit($issued,$signature,$pub,$server,time()));
    ok(!E::allowed($server,$dir.'/permit')); // Even an otherwise valid permit cannot unlock public build.
    ok($run(['issue',$dir.'/owner.secret',$dir.'/owner.public','coffee.example','30',$dir.'/permit'])!==0);
    ok(file_get_contents($dir.'/permit/deployment.json')===$issued);
}finally{
    foreach(glob($dir.'/permit/*') as $f)unlink($f);rmdir($dir.'/permit');
    foreach(glob($dir.'/*') as $f)unlink($f);rmdir($dir);
}
echo "PASS loopback policy, signed owner permit verification, issuer and no public activation\n";
