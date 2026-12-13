<?php
declare(strict_types=1);
$base=dirname(__DIR__).'/danehnegar-private/server/laravel';
if(!is_file($base.'/Installer.php')){http_response_code(503);exit('Installation package incomplete.');}
require $base.'/Installer.php';
