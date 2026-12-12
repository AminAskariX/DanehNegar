<?php
declare(strict_types=1);
namespace DanehNegar\Domain;
use InvalidArgumentException;

final class BrewSession
{
    /** Measurements use integer milligrams, hundredths of a percent, and hundredths of a degree. */
    public static function normalize(array $p,int $doseMg):array
    {
        $keys=['method','water_mg','beverage_mg','tds_bp','seconds','temperature_centi','notes'];
        if(count($p)!==count($keys)||array_diff($keys,array_keys($p)))throw new InvalidArgumentException('Invalid fields');
        if(!in_array($p['method'],['espresso','filter','immersion'],true))throw new InvalidArgumentException('Invalid method');
        if($doseMg<1||$doseMg>100000000)throw new InvalidArgumentException('Invalid dose');
        $b=self::integer($p['beverage_mg'],1,1000000000);
        $w=self::optional($p['water_mg'],1,1000000000);
        $tds=self::optional($p['tds_bp'],0,10000);
        if($tds!==null&&$b*$tds>$doseMg*10000)throw new InvalidArgumentException('Extraction exceeds 100 percent');
        $seconds=self::optional($p['seconds'],1,86400);
        $temp=self::optional($p['temperature_centi'],0,10000);
        if(!is_string($p['notes'])||strlen($p['notes'])>2000||preg_match('//u',$p['notes'])!==1)throw new InvalidArgumentException('Invalid notes');
        return ['method'=>$p['method'],'water_mg'=>$w,'beverage_mg'=>$b,'tds_bp'=>$tds,'seconds'=>$seconds,'temperature_centi'=>$temp,'notes'=>trim($p['notes'])];
    }
    private static function integer(mixed $v,int $min,int $max):int {
        if(!is_int($v)||$v<$min||$v>$max)throw new InvalidArgumentException('Invalid measurement');
        return $v;
    }
    private static function optional(mixed $v,int $min,int $max):?int {return $v===null?null:self::integer($v,$min,$max);}
    public static function metrics(int $doseMg,array $p):array {
        $b=$p['beverage_mg'];$tds=$p['tds_bp'];
        return ['beverage_ratio'=>$b/$doseMg,'water_ratio'=>$p['water_mg']===null?null:$p['water_mg']/$doseMg,
            'extraction_yield'=>$tds===null?null:$b*$tds/($doseMg*100),
            'dissolved_solids_g'=>$tds===null?null:$b*$tds/10000000,
            'average_flow'=>$p['seconds']===null?null:$b/1000/$p['seconds']];
    }
}
