<?php
declare(strict_types=1);
require __DIR__.'/../src/SensoryAssessment.php';
use DanehNegar\Domain\SensoryAssessment as S;
function check(bool $v):void{if(!$v)throw new RuntimeException('Assertion failed');}
function reject(callable $f):void{try{$f();}catch(InvalidArgumentException){return;}throw new RuntimeException('Expected rejection');}
$p=['protocol'=>'dn-intensity-v1','sample_code'=>' A12 ','intensity'=>array_fill_keys(S::AXES,3),'liking'=>null,'descriptors'=>['مرکبات',' شکلات ','مرکبات'],'notes'=>''];
$n=S::normalize($p);check($n['sample_code']==='A12');check(count($n['descriptors'])===2);check($n['liking']===null);
check(S::normalize(array_replace($p,['liking'=>0]))['liking']===0);
foreach([['protocol'=>'SCA'],['liking'=>6],['sample_code'=>' '],['intensity'=>['aroma'=>3]],['intensity'=>array_replace($p['intensity'],['body'=>2.5])],['descriptors'=>array_fill(0,13,'x')],['notes'=>str_repeat('x',4001)],['total'=>90]] as $bad)reject(fn()=>S::normalize(array_replace($p,$bad)));
echo "PASS sensory protocol, normalization and invalid data checks\n";
