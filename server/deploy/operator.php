<?php
declare(strict_types=1);
$base=dirname(__DIR__).'/danehnegar-private/server/laravel';
if(!is_file($base.'/Operator.php')){http_response_code(404);exit;}
require $base.'/Operator.php';
