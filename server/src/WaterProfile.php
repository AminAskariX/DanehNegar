<?php
declare(strict_types=1);
namespace DanehNegar\Domain;
use InvalidArgumentException;
final class WaterProfile {
    public const IONS=['calcium','magnesium','bicarbonate','sodium','chloride','sulfate','alkalinity'];
    /** All concentrations are integer hundredths of mg/L; alkalinity is as CaCO3. */
    public static function normalize(array $p):array {
        if(count($p)!==3||!is_string($p['name']??null)||trim($p['name'])===''||strlen($p['name'])>800||preg_match('//u',$p['name'])!==1||!is_string($p['notes']??null)||strlen($p['notes'])>4000||preg_match('//u',$p['notes'])!==1||!is_array($p['concentrations']??null))
            throw new InvalidArgumentException('Invalid profile');
        $v=$p['concentrations'];
        if(count($v)!==count(self::IONS)||array_diff(self::IONS,array_keys($v)))throw new InvalidArgumentException('Invalid concentrations');
        $out=[]; $known=false;
        foreach(self::IONS as $ion){
            $x=$v[$ion];
            if($x!==null&&(!is_int($x)||$x<0||$x>10000000))throw new InvalidArgumentException('Invalid concentration');
            $out[$ion]=$x;$known=$known||$x!==null;
        }
        if(!$known)throw new InvalidArgumentException('At least one measurement required');
        return ['name'=>trim($p['name']),'notes'=>trim($p['notes']),'concentrations'=>$out];
    }
    public static function metrics(array $v):array{
        $ca=$v['calcium']===null?null:$v['calcium']/100*2.497;
        $mg=$v['magnesium']===null?null:$v['magnesium']/100*4.118;
        $alk=$v['alkalinity']!==null?$v['alkalinity']/100:($v['bicarbonate']===null?null:$v['bicarbonate']/100*50.04/61.02);
        return ['calcium_hardness'=>$ca,'magnesium_hardness'=>$mg,'total_hardness'=>$ca===null||$mg===null?null:$ca+$mg,
            'alkalinity'=>$alk,'alkalinity_source'=>$v['alkalinity']!==null?'measured':($alk===null?null:'bicarbonate_estimate')];
    }
}
