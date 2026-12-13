<?php
declare(strict_types=1);
// Disposable CI router only. Not packaged; no public operation endpoint.
if(getenv('DN_SWITCH_HTTP_TEST')!=='1'||!in_array(PHP_SAPI,['cli','cli-server'],true)){http_response_code(404);exit(1);}
require __DIR__.'/../src/InstanceBackup.php';
require __DIR__.'/../src/ReleaseSwitch.php';
require __DIR__.'/../src/ReleaseAssets.php';
require __DIR__.'/../src/ReleaseRuntime.php';
use DanehNegar\Domain\ReleaseSwitch;
$root=getenv('DN_SWITCH_STORE');
if(!is_string($root)||!is_dir($root))throw new RuntimeException('Fixture store required');
$s=new ReleaseSwitch($root);
function application(string $release,string $root):\Illuminate\Foundation\Application{
    return \DanehNegar\Domain\ReleaseRuntime::boot($release,$root);
}
if(PHP_SAPI==='cli'){
    $state=$argv[1]==='init'?$s->initialize(str_repeat('a',40)):$s->status();
    switch($argv[1]){
        case 'init':break;
        case 'begin':$s->begin($state['active'],str_repeat('b',40),$state['generation'],fn()=>true);break;
        case 'probe':
            $s->probe($state['generation'],function($release)use($root){
                $app=application($release,$root);
                $k=$app->make(\Illuminate\Contracts\Http\Kernel::class);
                foreach(['/up','/login'] as $path){
                    $req=\Illuminate\Http\Request::create($path,'GET');
                    $r=$k->handle($req);if($r->getStatusCode()!==200)return false;$k->terminate($req,$r);
                }
                return true;
            });break;
        case 'activate':$s->activate($state['generation'],fn()=>true);break;
        case 'abort':$s->abort($state['generation']);break;
        default:throw new RuntimeException('Unknown fixture command');
    }exit;
}
if(!in_array($_SERVER['REMOTE_ADDR']??'',['127.0.0.1','::1'],true)){http_response_code(404);exit;}
function sendAsset(array $asset):void{
    header('Content-Type: '.$asset['type']);
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: no-store');
    header('Content-Length: '.$asset['size']);
    if(!$asset['head'])readfile($asset['path']);
}
try{
    try{$versioned=\DanehNegar\Domain\ReleaseAssets::versioned($_SERVER['REQUEST_URI']??'/');}
    catch(RuntimeException $e){http_response_code(404);exit;}
    if($versioned!==null){
        try{
            $s->servePublishedAsset($versioned['revision'],function($release)use($versioned){
                try{$asset=\DanehNegar\Domain\ReleaseAssets::resolve($release.'/tree/public_html',$versioned['uri'],$_SERVER['REQUEST_METHOD']??'GET');}
                catch(RuntimeException $e){http_response_code(404);return;}
                if($asset===null){http_response_code(404);return;}
                header('X-DN-Fixture-Revision: '.$versioned['revision']);sendAsset($asset);
            });
        }catch(RuntimeException $e){if($e->getMessage()==='Asset revision unavailable'){http_response_code(404);exit;}throw $e;}
        exit;
    }
    $s->serve(function($release,$state)use($root){
        header('X-DN-Fixture-Revision: '.$state['active']);
        try{
            $asset=\DanehNegar\Domain\ReleaseAssets::resolve($release.'/tree/public_html',$_SERVER['REQUEST_URI']??'/',$_SERVER['REQUEST_METHOD']??'GET');
        }catch(RuntimeException $e){http_response_code(404);header('Cache-Control: no-store');return;}
        if($asset!==null){
            sendAsset($asset);
            return;
        }
        $app=application($release,$root);$app->handleRequest(\Illuminate\Http\Request::capture());
    });
}catch(Throwable $e){http_response_code(503);header('Cache-Control: no-store');echo 'Fixture unavailable';}
