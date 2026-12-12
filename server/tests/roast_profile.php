<?php
declare(strict_types=1);
require __DIR__.'/../src/RoastProfile.php';
use DanehNegar\Domain\RoastProfile;
function check(bool $v):void{if(!$v)throw new RuntimeException('Assertion failed');}
function reject(callable $fn):void{try{$fn();}catch(InvalidArgumentException $e){return;}throw new RuntimeException('Expected invalid profile');}
$s=[['seconds'=>0,'bt'=>100,'et'=>null],['seconds'=>30,'bt'=>110.5,'et'=>160],['seconds'=>60,'bt'=>120,'et'=>170]];
$m=['yellow'=>15,'firstCrack'=>45,'drop'=>60];
$p=RoastProfile::normalize($s,$m);
check($p['samples'][0]['bt']===100.0);
check(RoastProfile::metrics(1000000,840000,$m)['dtr']===25.0);
check(RoastProfile::metrics(1000000,840000,$m)['loss_percent']===16.0);
reject(fn()=>RoastProfile::normalize([$s[0],$s[0]],$m));
reject(fn()=>RoastProfile::normalize(array_replace($s,[1=>['seconds'=>30,'bt'=>'110','et'=>null]]),$m));
reject(fn()=>RoastProfile::normalize($s,array_replace($m,['drop'=>70])));
reject(fn()=>RoastProfile::normalize($s,array_replace($m,['yellow'=>50])));
reject(fn()=>RoastProfile::normalize($s,['yellow'=>null,'firstCrack'=>null,'drop'=>10]));
check(RoastProfile::metrics(1000,840,['yellow'=>null,'firstCrack'=>null,'drop'=>60])['dtr']===null);
echo "PASS roast profile normalization, weights, milestone order and validation\n";
