<?php
declare(strict_types=1);
require __DIR__.'/../src/InventoryMath.php';
require __DIR__.'/../src/WorkspaceAccess.php';
use DanehNegar\Domain\InventoryMath as M;
use DanehNegar\Domain\WorkspaceAccess as A;

function same(mixed $actual, mixed $expected): void {
    if ($actual !== $expected) { throw new RuntimeException('Assertion failed: '.var_export([$actual,$expected],true)); }
}
function reject(callable $fn): void {
    try { $fn(); } catch (InvalidArgumentException) { return; }
    throw new RuntimeException('Expected validation failure');
}
$tests = [
    'half-up and exact full consumption' => function () { same(M::allocate(5,1,2),3); same(M::allocate(123,3,3),123); },
    'large exact allocation' => function () { same(M::allocate(M::MAX,1,2),4503599627370496); same(M::allocate(M::MAX,M::MAX-1,M::MAX),M::MAX-1); },
    'invalid quantity' => function () { reject(fn()=>M::allocate(3,0,1)); reject(fn()=>M::allocate(3,2,1)); reject(fn()=>M::allocate(3,1,0)); reject(fn()=>M::allocate(-1,1,1)); },
    'unit migration' => function () { same(M::fromGrams(8400),8400000); same(M::fromToman(5200000),52000000); reject(fn()=>M::fromGrams(M::MAX)); reject(fn()=>M::fromToman(M::MAX)); },
    'sum overflow' => function () { same(M::add(1,2),3); reject(fn()=>M::add(M::MAX,1)); },
    'conservation' => function () { $value=999999; $stock=1001; $spent=0; for($i=1;$i<=10;$i++){ $cost=M::allocate($value,$i*10,$stock); $stock-=$i*10; $value-=$cost; $spent+=$cost; same($value+$spent,999999); } same($stock,451); },
    'small arithmetic comparison' => function () { for($c=0;$c<40;$c++){for($w=1;$w<30;$w++){for($p=1;$p<=$w;$p++){same(M::allocate($c,$p,$w),intdiv(2*$c*$p+$w,2*$w));}}} },
    'organization and branch isolation' => function () { $m=['active'=>true,'organization'=>'org-a','branch'=>'east','role'=>'manager']; same(A::allows($m,'org-a','east','receive'),true); same(A::allows($m,'org-b','east','receive'),false); same(A::allows($m,'org-a','west','receive'),false); },
    'owner scope explicit and active' => function () { $m=['active'=>true,'organization'=>'a','branch'=>null,'role'=>'owner']; same(A::allows($m,'a','b','manage'),true); same(A::allows(array_diff_key($m,['branch'=>true]),'a','b','manage'),false); same(A::allows(array_replace($m,['active'=>false]),'a','b','manage'),false); },
    'least privilege' => function () { $m=['active'=>true,'organization'=>'a','branch'=>'b','role'=>'barista']; same(A::allows($m,'a','b','brew'),true); same(A::allows($m,'a','b','receive'),false); same(A::allows(array_replace($m,['role'=>'unknown']),'a','b','read'),false); },
];
foreach($tests as $name=>$test){$test();echo "PASS $name\n";}
echo count($tests)." tests passed\n";
