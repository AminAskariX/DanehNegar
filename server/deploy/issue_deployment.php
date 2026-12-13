<?php
declare(strict_types=1);
// Offline owner-side utility. Keys are never created by the public application.
require __DIR__.'/../src/InstanceBackup.php';
require __DIR__.'/../src/EditionPolicy.php';
use DanehNegar\Domain\InstanceBackup as B;
use DanehNegar\Domain\EditionPolicy as E;
try{
    if(PHP_SAPI!=='cli')throw new RuntimeException('CLI only');
    if($argc===4&&$argv[1]==='keygen'){
        $pair=sodium_crypto_sign_keypair();
        $secret=sodium_crypto_sign_secretkey($pair);
        B::writeFile($argv[2],$secret);
        B::writeFile($argv[3],bin2hex(sodium_crypto_sign_publickey($pair)));
        sodium_memzero($secret);sodium_memzero($pair);
        echo "Owner key pair written. Keep the secret offline; never commit either key configuration to the public repository.\n";
    }elseif($argc===7&&$argv[1]==='issue'){
        [,,$secretFile,$publicFile,$host,$days,$out]=$argv;
        if(!preg_match('/\A[1-9][0-9]{0,2}\z/',$days)||(int)$days>366||!is_dir($out)||is_link($out)||(fileperms($out)&0077)!==0)throw new RuntimeException('Private output directory and 1–366 days required');
        $secret=B::readFile($secretFile,64);$public=trim(B::readFile($publicFile,64));
        if(strlen($secret)!==64||!hash_equals(bin2hex(sodium_crypto_sign_publickey_from_secretkey($secret)),$public))throw new RuntimeException('Key pair mismatch');
        $now=time();$p=['format'=>1,'product'=>'DanehNegar','edition'=>'owner-commercial','host'=>$host,'license_id'=>bin2hex(random_bytes(16)),'not_before'=>$now,'expires_at'=>$now+(int)$days*86400];
        $json=json_encode($p,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES);
        $sig=sodium_crypto_sign_detached($json,$secret);sodium_memzero($secret);
        if(!E::verifyPermit($json,$sig,$public,['HTTP_HOST'=>$host,'HTTPS'=>'on'],$now))throw new RuntimeException('Invalid permit');
        foreach(['deployment.json','deployment.sig'] as $name)if(file_exists($out.'/'.$name)||is_link($out.'/'.$name))throw new RuntimeException('Permit already exists');
        B::writeFile($out.'/deployment.json',$json);B::writeFile($out.'/deployment.sig',$sig);
        echo "Signed permit written. It is not accepted by the public Community build.\n";
    }else throw new RuntimeException('Usage: issue_deployment.php keygen SECRET PUBLIC | issue SECRET PUBLIC HOST DAYS PRIVATE_OUTPUT');
}catch(Throwable $e){fwrite(STDERR,"Permit operation failed. Verify private paths and arguments; no existing file is overwritten.\n");exit(1);}
