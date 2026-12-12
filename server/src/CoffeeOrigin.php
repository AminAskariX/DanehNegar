<?php
declare(strict_types=1);
namespace DanehNegar\Domain;
use InvalidArgumentException;
final class CoffeeOrigin {
    public const FIELDS=['country','region','producer','variety','process','supplier','supplier_lot','notes'];
    public static function normalize(array $p):array{
        if(count($p)!==count(self::FIELDS)||array_diff(self::FIELDS,array_keys($p)))throw new InvalidArgumentException('Invalid origin fields');
        $out=[];$known=false;
        foreach(self::FIELDS as $k){
            $v=$p[$k];
            if($v===null){$out[$k]=null;continue;}
            if(!is_string($v)||strlen($v)>($k==='notes'?4000:400)||preg_match('//u',$v)!==1)throw new InvalidArgumentException('Invalid origin text');
            $out[$k]=trim($v)===''?null:trim($v);$known=$known||$out[$k]!==null;
        }
        if(!$known)throw new InvalidArgumentException('At least one declaration is required');
        return $out;
    }
}
