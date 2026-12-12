<?php
declare(strict_types=1);
namespace DanehNegar\Domain;
use InvalidArgumentException;
final class CafeMath {
    public static function multiply(int $v,int $cups):int{
        InventoryMath::checked($v);
        if($cups<1||$cups>1000||$v>intdiv(InventoryMath::MAX,$cups))throw new InvalidArgumentException('Invalid quantity or total');
        return $v*$cups;
    }
    public static function totals(int $price,int $extra,int $coffee,int $cups):array{
        $revenue=self::multiply($price,$cups);$other=self::multiply($extra,$cups);
        $cost=InventoryMath::add($coffee,$other);
        return ['revenue_rial'=>$revenue,'coffee_cost_rial'=>$coffee,'estimated_other_rial'=>$other,'estimated_total_cost_rial'=>$cost,'estimated_contribution_rial'=>$revenue-$cost];
    }
}
