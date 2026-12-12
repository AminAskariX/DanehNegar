<?php
declare(strict_types=1);
require __DIR__.'/../src/WaterProfile.php';
use DanehNegar\Domain\WaterProfile as W;
function check(bool $v):void{if(!$v)throw new RuntimeException('Assertion failed');}
function reject(callable $f):void{try{$f();}catch(InvalidArgumentException){return;}throw new RuntimeException('Expected rejection');}
$v=array_fill_keys(W::IONS,null);$v['calcium']=4000;$v['magnesium']=1200;$v['bicarbonate']=6102;
$p=['name'=>' آب نمونه ','notes'=>'','concentrations'=>$v];
$r=W::metrics(W::normalize($p)['concentrations']);
check(abs($r['total_hardness']-149.296)<1e-8);
check(abs($r['alkalinity']-50.04)<1e-8);
check($r['alkalinity_source']==='bicarbonate_estimate');
check(W::metrics(array_replace($v,['magnesium'=>null]))['total_hardness']===null);
check(W::metrics(array_replace($v,['alkalinity'=>0]))['alkalinity']===0);
foreach([['calcium'=>-1],['magnesium'=>1.5],['sulfate'=>10000001],['ph'=>7]] as $bad)reject(fn()=>W::normalize(array_replace($p,['concentrations'=>array_replace($v,$bad)])));
reject(fn()=>W::normalize(array_replace($p,['concentrations'=>array_fill_keys(W::IONS,null)])));
echo "PASS water units, hardness, alkalinity and strict validation\n";
