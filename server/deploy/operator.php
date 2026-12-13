<?php
declare(strict_types=1);
$base=dirname(__DIR__).'/danehnegar-private/server/laravel';
require_once dirname($base).'/src/EditionPolicy.php';
\DanehNegar\Domain\EditionPolicy::enforce($_SERVER,$base);
if(!is_file($base.'/Operator.php')){http_response_code(404);exit;}
require $base.'/Operator.php';
