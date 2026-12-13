<?php
declare(strict_types=1);
namespace DanehNegar\Domain;
use PDO;
use RuntimeException;
final class MysqlSchema {
    /** Only static shipped migrations, never request input or uploaded SQL. */
    public static function apply(PDO $db,string $name):void {
        if($db->getAttribute(PDO::ATTR_DRIVER_NAME)!=='mysql')throw new RuntimeException('MySQL required');
        if($name==='core')$file=__DIR__.'/../database/mysql-core.sql';
        elseif(preg_match('/\A[0-9_]+[a-z_]+\z/',$name))$file=__DIR__.'/../database/mysql/'.$name.'.sql';
        else throw new RuntimeException('Invalid migration name');
        $sql=file_get_contents($file);
        if($sql===false)throw new RuntimeException('MySQL schema missing');
        // Shipped SQL contains no semicolons in strings. MySQL DDL implicitly commits.
        foreach(explode(';',$sql) as $statement)if(trim($statement)!=='')$db->exec($statement);
    }
}
