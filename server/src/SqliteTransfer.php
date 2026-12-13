<?php
declare(strict_types=1);
namespace DanehNegar\Domain;
use PDO;
use RuntimeException;
use Throwable;

/**
 * Offline snapshot copy into a fresh, already migrated MySQL/MariaDB database.
 * No DDL, upserts, foreign-key disabling or source updates.
 */
final class SqliteTransfer {
    public const TABLES=['users','organizations','branches','members','workspace_audit','lots','operations','movements','roast_profiles','brew_sessions','brew_recipes','sensory_assessments','water_profiles','coffee_origins','cafe_menu','cafe_sales','cafe_orders','ingredients','ingredient_receipts','cafe_menu_ingredients','ingredient_consumption','cafe_menu_retirements','ingredient_waste'];
    private const MAX_ROWS=250000;
    private static function quote(string $name):string{
        if(!preg_match('/\A[a-z_][a-z0-9_]*\z/',$name))throw new RuntimeException('Unexpected schema identifier');
        return chr(96).$name.chr(96);
    }
    private static function columns(PDO $db,string $table,bool $sqlite):array{
        if($sqlite){
            $rows=$db->query('PRAGMA table_info('.self::quote($table).')')->fetchAll(PDO::FETCH_ASSOC);
            $columns=array_column($rows,'name');$keys=array_filter($rows,fn($r)=>(int)$r['pk']>0);
            usort($keys,fn($a,$b)=>(int)$a['pk']<=>(int)$b['pk']);$pk=array_column($keys,'name');
        }else{
            $q=$db->prepare('SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? ORDER BY ORDINAL_POSITION');
            $q->execute([$table]);$columns=$q->fetchAll(PDO::FETCH_COLUMN);$q->closeCursor();
            $q=$db->prepare("SELECT COLUMN_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND CONSTRAINT_NAME='PRIMARY' ORDER BY ORDINAL_POSITION");
            $q->execute([$table]);$pk=$q->fetchAll(PDO::FETCH_COLUMN);$q->closeCursor();
        }
        if(!$columns||!$pk)throw new RuntimeException('Missing table or primary key: '.$table);
        sort($columns,SORT_STRING);
        foreach($columns as $c)self::quote($c);
        return [$columns,$pk];
    }
    private static function tableNames(PDO $db,bool $sqlite):array{
        $sql=$sqlite?"SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'":"SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_TYPE='BASE TABLE'";
        $tables=$db->query($sql)->fetchAll(PDO::FETCH_COLUMN);sort($tables,SORT_STRING);return $tables;
    }
    private static function digest(PDO $db,string $table,array $columns,array $pk,?PDO $destination=null):array{
        $names=implode(',',array_map(self::quote(...),$columns));
        $order=implode(',',array_map(self::quote(...),$pk));
        $query=$db->query('SELECT '.$names.' FROM '.self::quote($table).' ORDER BY '.$order);
        $insert=$destination?->prepare('INSERT INTO '.self::quote($table).' ('.$names.') VALUES ('.implode(',',array_fill(0,count($columns),'?')).')');
        $ctx=hash_init('sha256');$count=0;
        try{
            while(($row=$query->fetch(PDO::FETCH_NUM))!==false){
                if(++$count>self::MAX_ROWS)throw new RuntimeException('Table exceeds offline transfer limit: '.$table);
                // Numeric values may be returned as ints or strings by different PDO drivers.
                // Null and empty strings remain distinct; no JSON decoding/re-encoding of stored fields.
                $canonical=array_map(fn($v)=>$v===null?null:(string)$v,$row);
                hash_update($ctx,json_encode($canonical,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE)."\n");
                if($insert){
                    foreach($row as $i=>$v)$insert->bindValue($i+1,$v,$v===null?PDO::PARAM_NULL:(is_int($v)?PDO::PARAM_INT:PDO::PARAM_STR));
                    $insert->execute();
                }
            }
        }finally{$query->closeCursor();}
        return ['rows'=>$count,'sha256'=>hash_final($ctx)];
    }
    public static function run(string $backup,PDO $destination,bool $dryRun=true):array{
        if(!is_file($backup)||!is_readable($backup))throw new RuntimeException('Readable SQLite backup required');
        if($destination->getAttribute(PDO::ATTR_DRIVER_NAME)!=='mysql'||$destination->inTransaction())throw new RuntimeException('Idle MySQL/MariaDB connection required');
        DatabaseTransaction::configure($destination);
        if((int)$destination->query('SELECT @@foreign_key_checks')->fetchColumn()!==1)throw new RuntimeException('Foreign keys must remain enabled');
        $source=new PDO('sqlite:'.$backup,null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
        $source->exec('PRAGMA query_only=ON');$source->exec('PRAGMA foreign_keys=ON');
        $source->exec('BEGIN');
        try{
            if($source->query('PRAGMA integrity_check')->fetchColumn()!=='ok'||$source->query('PRAGMA foreign_key_check')->fetch()!==false)throw new RuntimeException('Source integrity check failed');
            $expected=[...self::TABLES,'migrations'];sort($expected,SORT_STRING);
            if(self::tableNames($source,true)!==$expected||self::tableNames($destination,false)!==$expected)throw new RuntimeException('Schema table set differs from supported application version');
            $a=$source->query('SELECT migration FROM migrations ORDER BY migration')->fetchAll(PDO::FETCH_COLUMN);
            $b=$destination->query('SELECT migration FROM migrations ORDER BY migration')->fetchAll(PDO::FETCH_COLUMN);
            if($a!==$b)throw new RuntimeException('Migration versions differ');
            $engines=$destination->query("SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_TYPE='BASE TABLE'")->fetchAll(PDO::FETCH_COLUMN);
            if(array_filter($engines,fn($e)=>strtoupper((string)$e)!=='INNODB'))throw new RuntimeException('All destination tables must use InnoDB');
            if((int)$destination->query('SELECT COUNT(*) FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA=DATABASE()')->fetchColumn()!==0)throw new RuntimeException('Destination must not contain triggers');
            $schema=[];
            foreach(self::TABLES as $table){
                $schema[$table]=self::columns($source,$table,true);
                if($schema[$table]!==self::columns($destination,$table,false))throw new RuntimeException('Column or primary key mismatch: '.$table);
            }
            $destination->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
            $destination->beginTransaction();
            try{
                // Lock empty primary-key ranges; destination must additionally be offline.
                foreach(self::TABLES as $table){
                    $q=$destination->query('SELECT 1 FROM '.self::quote($table).' LIMIT 1 FOR UPDATE');
                    $exists=$q->fetchColumn()!==false;$q->closeCursor();
                    if($exists)throw new RuntimeException('Destination is not empty: '.$table);
                }
                $manifest=[];
                foreach(self::TABLES as $table){
                    [$columns,$pk]=$schema[$table];
                    $manifest[$table]=self::digest($source,$table,$columns,$pk,$dryRun?null:$destination);
                    if(!$dryRun&&self::digest($destination,$table,$columns,$pk)!==$manifest[$table])throw new RuntimeException('Verification failed: '.$table);
                }
                // Validate again after all inserts, before commit.
                if(!$dryRun)foreach(self::TABLES as $table){
                    [$columns,$pk]=$schema[$table];
                    if(self::digest($destination,$table,$columns,$pk)!==$manifest[$table])throw new RuntimeException('Final verification failed: '.$table);
                }
                if($dryRun)$destination->rollBack();else $destination->commit();
                return ['dry_run'=>$dryRun,'tables'=>$manifest,'total_rows'=>array_sum(array_column($manifest,'rows'))];
            }catch(Throwable $e){if($destination->inTransaction())$destination->rollBack();throw $e;}
        }finally{$source->exec('ROLLBACK');}
    }
}
