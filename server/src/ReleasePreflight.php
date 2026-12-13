<?php
declare(strict_types=1);
namespace DanehNegar\Domain;
use RuntimeException;
use ZipArchive;

/** Read-only preflight. It never extracts, installs or runs release code. */
final class ReleasePreflight {
    const MAX_ZIP=268435456;
    const MAX_EXPANDED=1073741824;
    private static function revision(mixed $v):bool{return is_string($v)&&preg_match('/\A[a-f0-9]{40}\z/',$v)===1;}
    private static function file(string $path,int $limit):string{
        clearstatcache(true,$path);
        if(!is_file($path)||is_link($path)||!is_readable($path)||filesize($path)>$limit||(fileperms($path)&0077)!==0)throw new RuntimeException('Private release file required');
        return $path;
    }
    private static function read(string $path,int $limit):string{
        $v=file_get_contents(self::file($path,$limit),false,null,0,$limit+1);
        if($v===false||strlen($v)>$limit)throw new RuntimeException('Invalid release file');
        return $v;
    }
    public static function manifest(string $from,string $to,int $size,string $hash,int $issued,int $expires):array{
        return ['format'=>1,'product'=>'DanehNegar','channel'=>'preview','from_revision'=>$from,'to_revision'=>$to,'size'=>$size,'sha256'=>$hash,'issued_at'=>$issued,'expires_at'=>$expires];
    }
    public static function verify(string $directory,string $keyPath,string $installed,?int $now=null):array{
        if(!extension_loaded('sodium')||!class_exists(ZipArchive::class))throw new RuntimeException('Sodium and ZIP required');
        if(!self::revision($installed)||!is_dir($directory)||is_link($directory)||(fileperms($directory)&0077)!==0)throw new RuntimeException('Private staging and known revision required');
        $key=trim(self::read($keyPath,128));
        if(!preg_match('/\A[a-fA-F0-9]{64}\z/',$key))throw new RuntimeException('Invalid trusted public key');
        $raw=self::read($directory.'/manifest.json',4096);
        $sig=self::read($directory.'/manifest.sig',64);
        if(strlen($sig)!==64||!sodium_crypto_sign_verify_detached($sig,$raw,hex2bin($key)))throw new RuntimeException('Signature rejected');
        $m=json_decode($raw,true,32,JSON_THROW_ON_ERROR);
        if(!is_array($m)||array_keys($m)!==array_keys(self::manifest('','',0,'',0,0))||$m['format']!==1||$m['product']!=='DanehNegar'||$m['channel']!=='preview'||!self::revision($m['from_revision'])||!self::revision($m['to_revision'])||$m['from_revision']!==$installed||$m['to_revision']===$installed||!is_int($m['size'])||$m['size']<1||$m['size']>self::MAX_ZIP||!is_string($m['sha256'])||!preg_match('/\A[a-f0-9]{64}\z/',$m['sha256'])||!is_int($m['issued_at'])||!is_int($m['expires_at']))throw new RuntimeException('Release manifest rejected');
        if(json_encode($m,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES)!==$raw)throw new RuntimeException('Manifest is not canonical');
        $now??=time();
        if($m['issued_at']<1||$m['issued_at']>$now+300||$m['expires_at']<=$now||$m['expires_at']<=$m['issued_at']||$m['expires_at']-$m['issued_at']>2592000)throw new RuntimeException('Release validity window rejected');
        $path=self::file($directory.'/package.zip',self::MAX_ZIP);
        if(filesize($path)!==$m['size']||!hash_equals($m['sha256'],(string)hash_file('sha256',$path)))throw new RuntimeException('Package digest rejected');
        $zip=new ZipArchive();
        if($zip->open($path,ZipArchive::RDONLY|ZipArchive::CHECKCONS)!==true)throw new RuntimeException('Invalid ZIP');
        $seen=[];$expanded=0;$prefix='danehnegar-private/server/laravel/';
        try{
            if($zip->numFiles<1||$zip->numFiles>100000)throw new RuntimeException('ZIP entry count rejected');
            for($i=0;$i<$zip->numFiles;$i++){
                $s=$zip->statIndex($i);if($s===false)throw new RuntimeException('ZIP metadata missing');
                $name=$s['name'];$clean=rtrim($name,'/');$parts=explode('/',$clean);
                if($clean===''||strlen($name)>1024||preg_match('/[\x00-\x1f\x7f\\\\:]/',$name)||in_array('',$parts,true)||in_array('.',$parts,true)||in_array('..',$parts,true)||isset($seen[$clean]))throw new RuntimeException('Unsafe ZIP path');
                if(!in_array($parts[0],['public_html','danehnegar-private','README-CPANEL.md'],true))throw new RuntimeException('Unexpected ZIP root');
                if($parts[0]==='README-CPANEL.md'&&$name!=='README-CPANEL.md')throw new RuntimeException('Unexpected documentation path');
                if(!$zip->getExternalAttributesIndex($i,$os,$attributes))throw new RuntimeException('ZIP attributes missing');
                if($os===ZipArchive::OPSYS_UNIX&&!in_array(($attributes>>16)&0170000,[0,0100000,0040000],true))throw new RuntimeException('Special ZIP entry rejected');
                if(($s['encryption_method']??0)!==0)throw new RuntimeException('Encrypted ZIP entry rejected');
                if($s['size']<0||$s['size']>self::MAX_EXPANDED-$expanded)throw new RuntimeException('ZIP expansion limit');
                $expanded+=$s['size'];$seen[$clean]=!str_ends_with($name,'/');
                if(in_array('.env',$parts,true)||preg_match('/(?:^|\/)(?:install\.(?:token|pending|complete|lock)|operator\.token|deployment\.(?:json|sig)|release-public\.key|maintenance\.flag|runtime\.lock|[^\/]+\.(?:sqlite|sqlite-wal|sqlite-shm|dnb))$/i',$clean))throw new RuntimeException('Runtime data in release');
                if(str_starts_with($clean,$prefix.'operator-backups/')||str_starts_with($clean,$prefix.'operator-updates/')||($seen[$clean]&&str_starts_with($clean,$prefix.'storage/')))throw new RuntimeException('Private runtime content in release');
            }
            foreach($seen as $name=>$regular){
                $parent=dirname($name);while($parent!=='.'){if(($seen[$parent]??false)===true)throw new RuntimeException('ZIP path collision');$parent=dirname($parent);}
            }
            foreach(['public_html/index.php','public_html/build/manifest.json',$prefix.'vendor/autoload.php',$prefix.'build-info.json'] as $required)if(($seen[$required]??false)!==true)throw new RuntimeException('Required release file missing');
            $stat=$zip->statName($prefix.'build-info.json');
            if($stat===false||$stat['size']>4096)throw new RuntimeException('Invalid build info');
            $info=json_decode($zip->getFromName($prefix.'build-info.json',4096),true,16,JSON_THROW_ON_ERROR);
            if(($info['revision']??null)!==$m['to_revision']||($info['channel']??null)!==$m['channel'])throw new RuntimeException('Embedded build revision mismatch');
        }finally{$zip->close();}
        return $m+['entries'=>count($seen),'expanded_bytes'=>$expanded];
    }
}
