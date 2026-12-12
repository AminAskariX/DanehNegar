<?php
declare(strict_types=1);
require __DIR__.'/../src/BrewSession.php';
use DanehNegar\Domain\BrewSession;
function check(bool $b):void{if(!$b)throw new RuntimeException('Assertion failed');}
function reject(callable $f):void{try{$f();}catch(InvalidArgumentException){return;}throw new RuntimeException('Expected rejection');}
$p=['method'=>'espresso','water_mg'=>null,'beverage_mg'=>36000,'tds_bp'=>1000,'seconds'=>30,'temperature_centi'=>9300,'notes'=>' تست '];
$n=BrewSession::normalize($p,18000);$r=BrewSession::metrics(18000,$n);
check($n['notes']==='تست');check(abs($r['extraction_yield']-20)<1e-10);
check(abs($r['dissolved_solids_g']-3.6)<1e-10);check(abs($r['average_flow']-1.2)<1e-10);
foreach([['tds_bp'=>10001],['tds_bp'=>9000],['beverage_mg'=>36.5],['seconds'=>0],['temperature_centi'=>10001],['method'=>'invalid'],['notes'=>str_repeat('a',2001)],['dose_mg'=>1],['cost_rial'=>1]] as $bad)reject(fn()=>BrewSession::normalize(array_replace($p,$bad),18000));
check(BrewSession::metrics(18000,BrewSession::normalize(array_replace($p,['tds_bp'=>null]),18000))['extraction_yield']===null);
echo "PASS BrewSession exact units, validation and metrics\n";
