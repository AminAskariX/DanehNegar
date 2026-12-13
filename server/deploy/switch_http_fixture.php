<?php
declare(strict_types=1);
// Disposable CI router only. Not packaged; no public operation endpoint.
if(getenv('DN_SWITCH_HTTP_TEST')!=='1'||!in_array(PHP_SAPI,['cli','cli-server'],true)){http_response_code(404);exit(1);}
require __DIR__.'/../src/InstanceBackup.php';
require __DIR__.'/../src/ReleaseSwitch.php';
use DanehNegar\Domain\ReleaseSwitch;
$root=getenv('DN_SWITCH_STORE');
if(!is_string($root)||!is_dir($root))throw new RuntimeException('Fixture store required');
$s=new ReleaseSwitch($root);
function application(string $release,string $root):\Illuminate\Foundation\Application{
    $base=$release.'/tree/danehnegar-private/server/laravel';
    $pub=$release.'/tree/public_html';
    if(is_file($base.'/.env')||is_file($base.'/bootstrap/cache/config.php'))throw new RuntimeException('Unexpected local config');
    $views=$root.'/shared/views/'.basename($release);
    if(!is_dir($views)&&!mkdir($views,0700,true))throw new RuntimeException('Compiled views unavailable');
    $_ENV['VIEW_COMPILED_PATH']=$views;$_SERVER['VIEW_COMPILED_PATH']=$views;
    require $base.'/vendor/autoload.php';
    $app=require $base.'/bootstrap/app.php';
    $app->useEnvironmentPath($root.'/shared');
    $app->useStoragePath($root.'/shared/storage');
    $app->usePublicPath($pub);
    return $app;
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
try{
    $s->serve(function($release,$state)use($root){
        header('X-DN-Fixture-Revision: '.$state['active']);
        $path=parse_url($_SERVER['REQUEST_URI']??'/',PHP_URL_PATH);
        if(is_string($path)&&preg_match('~\A/(?:assets|build)/[A-Za-z0-9_./-]+\z~',$path)){
            $public=$release.'/tree/public_html';$target=realpath($public.$path);
            $types=['css'=>'text/css','js'=>'text/javascript','mjs'=>'text/javascript','svg'=>'image/svg+xml','png'=>'image/png','woff2'=>'font/woff2'];
            $type=$types[pathinfo($path,PATHINFO_EXTENSION)]??null;
            if(!$target||!str_starts_with($target,$public.'/')||!is_file($target)||!$type||!in_array($_SERVER['REQUEST_METHOD'],['GET','HEAD'],true)){http_response_code(404);return;}
            header('Content-Type: '.$type);header('Cache-Control: no-store');
            if($_SERVER['REQUEST_METHOD']==='GET')readfile($target);
            return;
        }
        $app=application($release,$root);$app->handleRequest(\Illuminate\Http\Request::capture());
    });
}catch(Throwable $e){http_response_code(503);header('Cache-Control: no-store');echo 'Fixture unavailable';}
