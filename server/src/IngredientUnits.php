<?php
declare(strict_types=1);
namespace DanehNegar\Domain;
use InvalidArgumentException;
final class IngredientUnits {
    // Grams and millilitres use thousandths; pieces are whole counts.
    public static function quantity(mixed $v):int {
        if(!is_int($v)||$v<1)throw new InvalidArgumentException('Invalid ingredient quantity');
        return InventoryMath::checked($v);
    }
    public static function recipe(mixed $v):array {
        if(!is_array($v)||!array_is_list($v)||count($v)>20)throw new InvalidArgumentException('Invalid ingredients');
        $out=[];$seen=[];
        foreach($v as $r){
            if(!is_array($r)||count($r)!==2||!is_string($r['ingredient_id']??null)||!preg_match('/\A[A-Za-z0-9_-]{1,128}\z/',$r['ingredient_id'])||isset($seen[$r['ingredient_id']]))throw new InvalidArgumentException('Invalid ingredient row');
            $seen[$r['ingredient_id']]=true;
            $out[]=['ingredient_id'=>$r['ingredient_id'],'quantity'=>self::quantity($r['quantity']??null)];
        }
        usort($out,fn($a,$b)=>strcmp($a['ingredient_id'],$b['ingredient_id']));
        return $out;
    }
}
