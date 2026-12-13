<?php
declare(strict_types=1);
// Isolated Apache test only. No configuration or control operation from the HTTP request.
if(getenv('DN_SWITCH_HTTP_TEST')!=='1'){http_response_code(404);exit;}
$private=dirname(__DIR__).'/gateway-private';
foreach(['InstanceBackup','ReleaseSwitch','ReleaseAssets','ReleaseRuntime','EditionPolicy','ReleaseGateway'] as $name)require $private.'/'.$name.'.php';
\DanehNegar\Domain\ReleaseGateway::handle(dirname(__DIR__).'/http-store',true);
