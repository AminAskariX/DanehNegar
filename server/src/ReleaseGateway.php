<?php
declare(strict_types=1);
namespace DanehNegar\Domain;
use RuntimeException;
use Throwable;

/** Stable dispatcher for the experimental multi-release layout. No management routes. */
final class ReleaseGateway {
    private static function send(array $asset):void{
        header('Content-Type: '.$asset['type']);
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: no-store');
        header('Content-Length: '.$asset['size']);
        if(!$asset['head'])readfile($asset['path']);
    }
    private static function notFound():void{http_response_code(404);header('Cache-Control: no-store');}
    public static function handle(string $root,bool $fixtureHeader=false):void{
        // Multi-release integration is still Community-only; owner deployment is not wired here.
        if(!EditionPolicy::local($_SERVER)){http_response_code(403);header('Cache-Control: no-store');return;}
        try{
            $switch=new ReleaseSwitch($root);
            $uri=$_SERVER['REQUEST_URI']??'/';$method=$_SERVER['REQUEST_METHOD']??'GET';
            try{$versioned=ReleaseAssets::versioned($uri);}catch(RuntimeException $e){self::notFound();return;}
            if($versioned!==null){
                try{
                    $switch->servePublishedAsset($versioned['revision'],function($release)use($versioned,$method,$fixtureHeader){
                        try{$asset=ReleaseAssets::resolve($release.'/tree/public_html',$versioned['uri'],$method);}
                        catch(RuntimeException $e){self::notFound();return;}
                        if($asset===null){self::notFound();return;}
                        if($fixtureHeader)header('X-DN-Fixture-Revision: '.$versioned['revision']);
                        self::send($asset);
                    });
                }catch(RuntimeException $e){if($e->getMessage()==='Asset revision unavailable'){self::notFound();return;}throw $e;}
                return;
            }
            $switch->serve(function($release,$state)use($root,$uri,$method,$fixtureHeader){
                if($fixtureHeader)header('X-DN-Fixture-Revision: '.$state['active']);
                try{$asset=ReleaseAssets::resolve($release.'/tree/public_html',$uri,$method);}
                catch(RuntimeException $e){self::notFound();return;}
                if($asset!==null){self::send($asset);return;}
                $app=ReleaseRuntime::boot($release,$root);
                $app->handleRequest(\Illuminate\Http\Request::capture());
            });
        }catch(Throwable $e){
            // Do not leak private paths or errors. Log only a generic event.
            if(!headers_sent()){http_response_code(503);header('Cache-Control: no-store');}
            error_log('DanehNegar release gateway unavailable');
            echo 'Service unavailable';
        }
    }
}
