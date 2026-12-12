<?php
declare(strict_types=1);
namespace DanehNegar\Domain;
use InvalidArgumentException;

final class RoastProfile
{
    /** Strict normalized data; weights and metrics are not accepted from the client. */
    public static function normalize(mixed $samples,mixed $milestones):array
    {
        if(!is_array($samples)||!array_is_list($samples)||count($samples)<2||count($samples)>10000||!is_array($milestones)||count($milestones)!==3)
            throw new InvalidArgumentException('Invalid profile');
        $rows=[];$previous=-1;
        foreach($samples as $row){
            if(!is_array($row)||count($row)!==3||!array_key_exists('et',$row))throw new InvalidArgumentException('Invalid sample');
            $s=$row['seconds']??null;$bt=$row['bt']??null;$et=$row['et'];
            if(!is_int($s)||$s<0||$s>14400||$s<=$previous||($previous===-1&&$s!==0))
                throw new InvalidArgumentException('Invalid time sequence');
            $rows[]=['seconds'=>$s,'bt'=>self::temperature($bt,500),'et'=>$et===null?null:self::temperature($et,600)];
            $previous=$s;
        }
        foreach(['yellow','firstCrack','drop'] as $k)if(!array_key_exists($k,$milestones))throw new InvalidArgumentException('Missing milestone');
        $drop=$milestones['drop'];$yellow=$milestones['yellow'];$crack=$milestones['firstCrack'];
        if(!is_int($drop)||$drop<=0||$drop>$previous)throw new InvalidArgumentException('Invalid drop');
        foreach([$yellow,$crack] as $v)if($v!==null&&(!is_int($v)||$v<=0||$v>=$drop))throw new InvalidArgumentException('Invalid milestone');
        if($yellow!==null&&$crack!==null&&$yellow>=$crack)throw new InvalidArgumentException('Invalid order');
        if(count(array_filter($rows,fn($r)=>$r['seconds']<=$drop))<2)throw new InvalidArgumentException('Insufficient samples before drop');
        return ['samples'=>$rows,'milestones'=>['yellow'=>$yellow,'firstCrack'=>$crack,'drop'=>$drop]];
    }
    private static function temperature(mixed $v,int $max):float
    {
        if((!is_float($v)&&!is_int($v))||!is_finite((float)$v)||$v< -50||$v>$max)throw new InvalidArgumentException('Invalid temperature');
        return $v==0?0.0:(float)$v;
    }
    public static function metrics(int $green,int $roasted,array $m):array
    {
        if($green<=0||$roasted<=0||$roasted>$green)throw new InvalidArgumentException('Invalid batch weight');
        $dev=$m['firstCrack']===null?null:$m['drop']-$m['firstCrack'];
        return ['loss_percent'=>($green-$roasted)/$green*100,'duration_seconds'=>$m['drop'],'development_seconds'=>$dev,
            'dtr'=>$dev===null?null:$dev/$m['drop']*100,'drying_seconds'=>$m['yellow'],
            'maillard_seconds'=>$m['yellow']===null||$m['firstCrack']===null?null:$m['firstCrack']-$m['yellow']];
    }
}
