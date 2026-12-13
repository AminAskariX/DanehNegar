<?php
declare(strict_types=1);
namespace DanehNegar\Domain;
use RuntimeException;

/** Restrictive code-only eligibility check, NOT a proof of semantic compatibility. */
final class ReleaseCompatibility {
    private static function inventory(string $path):array{
        if(!is_dir($path)||is_link($path))throw new RuntimeException('Schema directory missing');
        $out=[];
        $it=new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($path,\FilesystemIterator::SKIP_DOTS),\RecursiveIteratorIterator::SELF_FIRST);
        foreach($it as $e){
            if($e->isLink()||(!$e->isDir()&&!$e->isFile()))throw new RuntimeException('Unsafe schema entry');
            $name=substr($e->getPathname(),strlen($path)+1);
            if($e->isDir()){$out[$name.'/']='directory';continue;}
            if(!preg_match('/\.(?:php|sql)\z/',$name)||$e->getSize()>2097152)throw new RuntimeException('Unexpected schema file');
            $digest=hash_file('sha256',$e->getPathname());
            if($digest===false)throw new RuntimeException('Schema hash failed');
            $out[$name]=$digest;
            if(count($out)>2000)throw new RuntimeException('Schema inventory exceeds limit');
        }
        if(!$out)throw new RuntimeException('Empty schema inventory');
        ksort($out,SORT_STRING);return $out;
    }
    public static function assertCodeOnly(string $currentTree,string $candidateTree):void{
        foreach(['danehnegar-private/server/database','danehnegar-private/server/laravel/database/migrations'] as $path){
            if(self::inventory($currentTree.'/'.$path)!==self::inventory($candidateTree.'/'.$path))throw new RuntimeException('Schema-changing release requires a separate upgrade path');
        }
    }
}
