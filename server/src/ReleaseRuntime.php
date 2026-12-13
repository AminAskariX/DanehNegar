<?php
declare(strict_types=1);
namespace DanehNegar\Domain;
use RuntimeException;

/** Experimental runtime layout used by isolated HTTP tests; not an installation tool. */
final class ReleaseRuntime {
    private static function directory(string $path):string{
        $real=realpath($path);
        if($real===false||!is_dir($path)||is_link($path))throw new RuntimeException('Runtime directory missing');
        return $real;
    }
    public static function boot(string $release,string $root):\Illuminate\Foundation\Application{
        $root=self::directory($root);$release=self::directory($release);
        $revision=basename($release);
        if(!preg_match('/\A[a-f0-9]{40}\z/',$revision)||$release!==$root.'/releases/'.$revision||is_link($root.'/releases'))throw new RuntimeException('Unexpected release path');
        $shared=self::directory($root.'/shared');
        if($shared!==$root.'/shared'||(fileperms($shared)&0077)!==0)throw new RuntimeException('Private shared runtime required');
        $base=self::directory($release.'/tree/danehnegar-private/server/laravel');
        $pub=self::directory($release.'/tree/public_html');
        if($base!==$release.'/tree/danehnegar-private/server/laravel'||$pub!==$release.'/tree/public_html')throw new RuntimeException('Unexpected application path');
        foreach(glob($base.'/.env*')?:[] as $env)if(basename($env)!=='.env.example')throw new RuntimeException('Release-specific configuration forbidden');
        foreach(['config.php','routes-v7.php','events.php'] as $name)if(file_exists($base.'/bootstrap/cache/'.$name))throw new RuntimeException('Release-specific configuration cache forbidden');
        if(file_exists($pub.'/hot')||is_link($pub.'/hot'))throw new RuntimeException('Development asset server forbidden');
        $storage=self::directory($shared.'/storage');
        if($storage!==$shared.'/storage')throw new RuntimeException('Unexpected storage path');
        $views=$shared.'/views';
        if(!is_dir($views)&&!mkdir($views,0700))throw new RuntimeException('Compiled views unavailable');
        if(is_link($views)||!is_dir($views))throw new RuntimeException('Unexpected view directory');
        $compiled=$views.'/'.$revision;
        if(!is_dir($compiled)&&!mkdir($compiled,0700))throw new RuntimeException('Compiled views unavailable');
        if(is_link($compiled)||!is_dir($compiled))throw new RuntimeException('Unexpected compiled view directory');
        $_ENV['VIEW_COMPILED_PATH']=$compiled;$_SERVER['VIEW_COMPILED_PATH']=$compiled;
        // The URL contains no filesystem path. The stable router resolves only retained releases.
        $_ENV['ASSET_URL']='/_dn_assets/'.$revision;$_SERVER['ASSET_URL']='/_dn_assets/'.$revision;
        require $base.'/vendor/autoload.php';
        $app=require $base.'/bootstrap/app.php';
        $app->useEnvironmentPath($shared);
        $app->useStoragePath($storage);
        $app->usePublicPath($pub);
        return $app;
    }
}
