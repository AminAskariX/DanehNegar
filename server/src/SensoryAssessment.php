<?php
declare(strict_types=1);
namespace DanehNegar\Domain;
use InvalidArgumentException;
final class SensoryAssessment {
    public const AXES=['aroma','acidity','sweetness','bitterness','body','aftertaste'];
    public const PROTOCOL='dn-intensity-v1';
    public static function normalize(array $p):array {
        $keys=['protocol','sample_code','intensity','liking','descriptors','notes'];
        if(count($p)!==count($keys)||array_diff($keys,array_keys($p))||$p['protocol']!==self::PROTOCOL)
            throw new InvalidArgumentException('Invalid protocol or fields');
        $scores=$p['intensity'];
        if(!is_array($scores)||count($scores)!==count(self::AXES)||array_diff(self::AXES,array_keys($scores)))
            throw new InvalidArgumentException('Invalid intensity axes');
        $normalized=[];
        foreach(self::AXES as $axis)$normalized[$axis]=self::score($scores[$axis]);
        $liking=$p['liking']===null?null:self::score($p['liking']);
        $tags=$p['descriptors'];
        if(!is_array($tags)||!array_is_list($tags)||count($tags)>12)throw new InvalidArgumentException('Invalid descriptors');
        $out=[];
        foreach($tags as $tag){$tag=self::str($tag,160,false);if(!in_array($tag,$out,true))$out[]=$tag;}
        sort($out,SORT_STRING);
        return ['protocol'=>self::PROTOCOL,'sample_code'=>self::str($p['sample_code'],120,false),
            'intensity'=>$normalized,'liking'=>$liking,'descriptors'=>$out,'notes'=>self::str($p['notes'],4000,true)];
    }
    private static function score(mixed $v):int {
        if(!is_int($v)||$v<0||$v>5)throw new InvalidArgumentException('Invalid score');
        return $v;
    }
    private static function str(mixed $v,int $max,bool $empty):string{
        if(!is_string($v)||strlen($v)>$max||preg_match('//u',$v)!==1||(!$empty&&trim($v)===''))throw new InvalidArgumentException('Invalid text');
        return trim($v);
    }
}
