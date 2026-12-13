<?php
declare(strict_types=1);
// Offline trusted release workstation only; never deploy this script or secret key.
require __DIR__.'/../src/ReleasePreflight.php';
require __DIR__.'/../src/InstanceBackup.php';
use DanehNegar\Domain\ReleasePreflight as R;
use DanehNegar\Domain\InstanceBackup as B;
try{
    if(PHP_SAPI!=='cli'||!extension_loaded('sodium')||!class_exists(ZipArchive::class))throw new RuntimeException('CLI Sodium and ZIP required');
    $mode=$argv[1]??'';
    if($mode==='keygen'&&$argc===4){
        $pair=sodium_crypto_sign_keypair();
        B::writeFile($argv[2],sodium_crypto_sign_secretkey($pair));
        B::writeFile($argv[3],bin2hex(sodium_crypto_sign_publickey($pair)));
        echo "Signing keypair created. Keep secret offline.\n";
    }elseif($mode==='sign'&&$argc===6){
        [,,$dir,$keyPath,$publicPath,$from]=$argv;
        if(!is_dir($dir)||is_link($dir)||(fileperms($dir)&0077)!==0||!preg_match('/\A[a-f0-9]{40}\z/',$from))throw new RuntimeException('Private staging and source revision required');
        $secret=B::readFile($keyPath,64);
        if(strlen($secret)!==64)throw new RuntimeException('Invalid secret');
        if(!hash_equals(bin2hex(sodium_crypto_sign_publickey_from_secretkey($secret)),trim(B::readFile($publicPath,128))))throw new RuntimeException('Key mismatch');
        $p=$dir.'/package.zip';clearstatcache(true,$p);
        if(!is_file($p)||is_link($p)||filesize($p)>R::MAX_ZIP||(fileperms($p)&0077)!==0)throw new RuntimeException('Private package required');
        $z=new ZipArchive();if($z->open($p,ZipArchive::RDONLY|ZipArchive::CHECKCONS)!==true)throw new RuntimeException('Invalid ZIP');
        try{$stat=$z->statName('danehnegar-private/server/laravel/build-info.json');if(!$stat||$stat['size']>4096)throw new RuntimeException('Missing build revision');$info=json_decode($z->getFromName('danehnegar-private/server/laravel/build-info.json',4096),true,16,JSON_THROW_ON_ERROR);}finally{$z->close();}
        $to=$info['revision']??null;if(!is_string($to)||!preg_match('/\A[a-f0-9]{40}\z/',$to)||$to===$from||($info['channel']??null)!=='preview')throw new RuntimeException('Invalid target revision');
        $now=time();$raw=json_encode(R::manifest($from,$to,filesize($p),hash_file('sha256',$p),$now,$now+604800),JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES);
        // Never overwrite an existing manifest or signature. Verify again using the public key.
        if(file_exists($dir.'/manifest.json')||file_exists($dir.'/manifest.sig'))throw new RuntimeException('Manifest already exists');
        B::writeFile($dir.'/manifest.json',$raw);B::writeFile($dir.'/manifest.sig',sodium_crypto_sign_detached($raw,$secret));
        R::verify($dir,$publicPath,$from);
        sodium_memzero($secret);
        echo "Signed preview manifest verified. Review provenance before distributing.\n";
    }else throw new RuntimeException('Usage: sign_release.php keygen SECRET PUBLIC | sign PRIVATE_STAGE SECRET PUBLIC FROM_REVISION');
}catch(Throwable $e){fwrite(STDERR,"Release operation failed: ".$e->getMessage()."\n");exit(1);}
