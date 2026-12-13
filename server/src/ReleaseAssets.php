<?php
declare(strict_types=1);
namespace DanehNegar\Domain;
use RuntimeException;

/** Resolve only published static assets of the selected release; never execute files. */
final class ReleaseAssets {
    private const TYPES=['css'=>'text/css; charset=UTF-8','js'=>'text/javascript; charset=UTF-8','mjs'=>'text/javascript; charset=UTF-8','svg'=>'image/svg+xml','png'=>'image/png','jpg'=>'image/jpeg','jpeg'=>'image/jpeg','webp'=>'image/webp','ico'=>'image/x-icon','woff'=>'font/woff','woff2'=>'font/woff2'];
    /** Recognize explicit revision routes; the caller must authorize the revision. */
    public static function versioned(string $uri):?array{
        $path=explode('?',$uri,2)[0];$decoded=rawurldecode($path);
        if(!preg_match('~\A/_dn_assets(?:/|\\\\|$)~i',$decoded))return null;
        if($decoded!==$path||!preg_match('~\A/_dn_assets/([a-f0-9]{40})(/(?:assets|build/assets)/[A-Za-z0-9._/-]+)\z~',$path,$m))throw new RuntimeException('Asset rejected');
        return ['revision'=>$m[1],'uri'=>$m[2]];
    }
    /** Null means an ordinary application route. Invalid asset routes throw, not fall through. */
    public static function resolve(string $public,string $uri,string $method):?array{
        $path=explode('?',$uri,2)[0];
        $decoded=rawurldecode($path);
        // Reserve both namespaces even for malformed/encoded requests.
        if(!preg_match('~\A/(?:assets|build)(?:/|\\\\|$)~i',$decoded))return null;
        if(!in_array($method,['GET','HEAD'],true)||$decoded!==$path||strlen($path)>1024||!preg_match('~\A/(?:assets/|build/assets/)[A-Za-z0-9._/-]+\z~',$path))throw new RuntimeException('Asset rejected');
        $parts=explode('/',substr($path,1));
        foreach($parts as $part)if($part===''||$part[0]==='.'||strlen($part)>255)throw new RuntimeException('Asset rejected');
        $type=self::TYPES[pathinfo($path,PATHINFO_EXTENSION)]??null;
        $root=realpath($public);
        if($root===false||is_link($public)||!$type)throw new RuntimeException('Asset rejected');
        $file=$root;
        foreach($parts as $part){$file.='/'.$part;if(is_link($file))throw new RuntimeException('Asset rejected');}
        if(!is_file($file)||realpath($file)!==$file||!is_readable($file))throw new RuntimeException('Asset rejected');
        $size=filesize($file);
        if($size===false||$size>33554432)throw new RuntimeException('Asset rejected');
        return ['path'=>$file,'type'=>$type,'size'=>$size,'head'=>$method==='HEAD'];
    }
}
