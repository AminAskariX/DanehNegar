<?php
declare(strict_types=1);
require __DIR__.'/../src/InventoryMath.php';
require __DIR__.'/../src/CafeMath.php';
use DanehNegar\Domain\CafeMath as C;
use DanehNegar\Domain\InventoryMath as I;
function check(bool $v):void{if(!$v)throw new RuntimeException('Assertion failed');}
$r=C::totals(1000000,200000,180000,2);
check($r['estimated_total_cost_rial']===580000&&$r['estimated_contribution_rial']===1420000);
check(C::totals(0,0,1,1)['estimated_contribution_rial']===-1);
foreach([[I::MAX,2],[1,0],[1,1001],[-1,1]] as [$v,$n]){try{C::multiply($v,$n);}catch(InvalidArgumentException){continue;}throw new RuntimeException('Expected rejection');}
echo "PASS cafe integer totals, negative contribution and overflow\n";
