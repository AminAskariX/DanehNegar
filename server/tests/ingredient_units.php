<?php
declare(strict_types=1);
require __DIR__.'/../src/InventoryMath.php';
require __DIR__.'/../src/IngredientUnits.php';
use DanehNegar\Domain\IngredientUnits as I;
function reject(callable $f):void{try{$f();}catch(InvalidArgumentException){return;}throw new RuntimeException('Expected rejection');}
$a=['ingredient_id'=>'a','quantity'=>1];$b=['ingredient_id'=>'b','quantity'=>1000];
if(I::recipe([$b,$a])!==[$a,$b]||I::recipe([])!==[])throw new RuntimeException('Canonical recipe failed');
foreach([[$a,$a],[['ingredient_id'=>'a','quantity'=>0]],[['ingredient_id'=>'a','quantity'=>1.5]],[['ingredient_id'=>'a','quantity'=>1,'price'=>0]],null] as $v)reject(fn()=>I::recipe($v));
echo "PASS ingredient units and canonical recipe validation\n";
