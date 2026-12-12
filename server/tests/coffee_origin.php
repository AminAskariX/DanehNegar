<?php
declare(strict_types=1);
require __DIR__.'/../src/CoffeeOrigin.php';
use DanehNegar\Domain\CoffeeOrigin as C;
function check(bool $v):void{if(!$v)throw new RuntimeException('Assertion failed');}
function reject(callable $f):void{try{$f();}catch(InvalidArgumentException){return;}throw new RuntimeException('Expected rejection');}
$p=array_fill_keys(C::FIELDS,null);$p['country']=' اتیوپی ';$p['region']=' ';
$n=C::normalize($p);check($n['country']==='اتیوپی'&&$n['region']===null);
reject(fn()=>C::normalize(array_fill_keys(C::FIELDS,null)));
reject(fn()=>C::normalize(array_replace($p,['country'=>123])));
reject(fn()=>C::normalize(array_replace($p,['verified'=>true])));
reject(fn()=>C::normalize(array_replace($p,['notes'=>str_repeat('x',4001)])));
echo "PASS origin normalization, unknown fields and provenance validation\n";
