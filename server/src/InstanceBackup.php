<?php
declare(strict_types=1);
namespace DanehNegar\Domain;
use PDO;
use RuntimeException;
use Throwable;

/** Authenticated, bounded, whole-instance backup. Only for trusted server operators. */
final class InstanceBackup {
    private const MAGIC="DNBACKUP1\n";
    private const LIMIT=8388608;
    private static function schema(PDO $db):array{
        $sqlite=$db->getAttribute(PDO::ATTR_DRIVER_NAME)==='sqlite';
        $expected=[...SqliteTransfer::TABLES,'migrations'];sort($expected,SORT_STRING);
        if(SqliteTransfer::tableNames($db,$sqlite)!==$expected)throw new RuntimeException('Unexpected table set');
        if($sqlite){
            if($db->query('PRAGMA foreign_key_check')->fetch()!==false)throw new RuntimeException('Foreign key check failed');
            if((int)$db->query("SELECT COUNT(*) FROM sqlite_master WHERE type='trigger'")->fetchColumn()!==0)throw new RuntimeException('Triggers not supported');
        }else{
            if((int)$db->query('SELECT @@foreign_key_checks')->fetchColumn()!==1)throw new RuntimeException('Foreign keys required');
            $engines=$db->query("SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_TYPE='BASE TABLE'")->fetchAll(PDO::FETCH_COLUMN);
            if(array_filter($engines,fn($e)=>strtoupper((string)$e)!=='INNODB'))throw new RuntimeException('InnoDB required');
            if((int)$db->query('SELECT COUNT(*) FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA=DATABASE()')->fetchColumn()!==0)throw new RuntimeException('Triggers not supported');
        }
        $tables=[];
        foreach(SqliteTransfer::TABLES as $t)$tables[$t]=SqliteTransfer::columns($db,$t,$sqlite);
        return ['migrations'=>$db->query('SELECT migration FROM migrations ORDER BY migration')->fetchAll(PDO::FETCH_COLUMN),'tables'=>$tables];
    }
    private static function rows(PDO $db,string $t,array $schema,int &$budget):array{
        [$cols,$pk]=$schema;
        $q=$db->query('SELECT '.implode(',',array_map(SqliteTransfer::quote(...),$cols)).' FROM '.SqliteTransfer::quote($t).' ORDER BY '.implode(',',array_map(SqliteTransfer::quote(...),$pk)));
        $rows=[];
        try{while(($r=$q->fetch(PDO::FETCH_NUM))!==false){
            $r=array_map(fn($v)=>$v===null?null:(string)$v,$r);
            $budget-=strlen(json_encode($r,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE))+1;
            if($budget<0||count($rows)>=250000)throw new RuntimeException('Backup exceeds bounded snapshot limit');
            $rows[]=$r;
        }}finally{$q->closeCursor();}
        return $rows;
    }
    private static function key(string $key):void{if(strlen($key)!==32)throw new RuntimeException('A 32-byte random key is required');}
    public static function seal(array $data,string $key):string{
        self::key($key);$plain=json_encode($data,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
        if(strlen($plain)>self::LIMIT)throw new RuntimeException('Backup exceeds size limit');
        $nonce=random_bytes(12);$tag='';
        $cipher=openssl_encrypt($plain,'aes-256-gcm',$key,OPENSSL_RAW_DATA,$nonce,$tag,self::MAGIC,16);
        if($cipher===false||strlen($tag)!==16)throw new RuntimeException('Encryption failed');
        return self::MAGIC.$nonce.$tag.$cipher;
    }
    public static function open(string $blob,string $key):array{
        self::key($key);$n=strlen(self::MAGIC);
        if(strlen($blob)<$n+29||strlen($blob)>self::LIMIT+$n+28||!str_starts_with($blob,self::MAGIC))throw new RuntimeException('Invalid backup format');
        $plain=openssl_decrypt(substr($blob,$n+28),'aes-256-gcm',$key,OPENSSL_RAW_DATA,substr($blob,$n,12),substr($blob,$n+12,16),self::MAGIC);
        if($plain===false)throw new RuntimeException('Backup authentication failed');
        $d=json_decode($plain,true,512,JSON_THROW_ON_ERROR);
        if(!is_array($d)||($d['format']??null)!==1||!is_array($d['schema']??null)||!is_array($d['rows']??null))throw new RuntimeException('Invalid backup data');
        return $d;
    }
    public static function snapshot(PDO $db,string $key):string{
        self::key($key);DatabaseTransaction::configure($db);
        if($db->inTransaction())throw new RuntimeException('Idle connection required');
        DatabaseTransaction::begin($db,false,'');
        try{
            $schema=self::schema($db);$rows=[];$budget=self::LIMIT;
            foreach(SqliteTransfer::TABLES as $t)$rows[$t]=self::rows($db,$t,$schema['tables'][$t],$budget);
            $blob=self::seal(['format'=>1,'created_at'=>gmdate('Y-m-d\TH:i:s\Z'),'schema'=>$schema,'rows'=>$rows],$key);
            DatabaseTransaction::commit($db);return $blob;
        }catch(Throwable $e){DatabaseTransaction::rollback($db);throw $e;}
    }
    /** Both verify and apply exercise inserts and constraints; verify always rolls back. Destination must be offline and empty. */
    public static function restore(PDO $db,string $blob,string $key,bool $apply=false):array{
        $data=self::open($blob,$key);DatabaseTransaction::configure($db);
        if($db->inTransaction())throw new RuntimeException('Idle destination required');
        $sqlite=$db->getAttribute(PDO::ATTR_DRIVER_NAME)==='sqlite';
        // Unlike an organizational writer, this holds the entire SQLite write lock or locks all empty MySQL tables.
        DatabaseTransaction::begin($db,true,'');
        try{
            $schema=self::schema($db);
            if($schema!==$data['schema']||array_keys($data['rows'])!==SqliteTransfer::TABLES)throw new RuntimeException('Backup schema mismatch');
            foreach(SqliteTransfer::TABLES as $t){
                $q=$db->query('SELECT 1 FROM '.SqliteTransfer::quote($t).' LIMIT 1'.($sqlite?'':' FOR UPDATE'));
                $exists=$q->fetchColumn()!==false;$q->closeCursor();
                if($exists)throw new RuntimeException('Destination is not empty');
            }
            $counts=[];
            foreach(SqliteTransfer::TABLES as $t){
                [$cols]=$schema['tables'][$t];$rows=$data['rows'][$t];
                if(!is_array($rows)||!array_is_list($rows)||count($rows)>250000)throw new RuntimeException('Invalid backup rows');
                $q=$db->prepare('INSERT INTO '.SqliteTransfer::quote($t).' ('.implode(',',array_map(SqliteTransfer::quote(...),$cols)).') VALUES ('.implode(',',array_fill(0,count($cols),'?')).')');
                foreach($rows as $row){
                    if(!is_array($row)||!array_is_list($row)||count($row)!==count($cols))throw new RuntimeException('Invalid backup row');
                    foreach($row as $i=>$v){
                        if($v!==null&&!is_string($v))throw new RuntimeException('Invalid backup value');
                        $q->bindValue($i+1,$v,$v===null?PDO::PARAM_NULL:PDO::PARAM_STR);
                    }
                    $q->execute();
                }
                $counts[$t]=count($rows);
            }
            $budget=self::LIMIT;
            foreach(SqliteTransfer::TABLES as $t)if(self::rows($db,$t,$schema['tables'][$t],$budget)!==$data['rows'][$t])throw new RuntimeException('Restored values differ');
            if($sqlite&&$db->query('PRAGMA foreign_key_check')->fetch()!==false)throw new RuntimeException('Restored foreign keys invalid');
            if($apply)DatabaseTransaction::commit($db);else DatabaseTransaction::rollback($db);
            return ['applied'=>$apply,'tables'=>$counts,'total_rows'=>array_sum($counts)];
        }catch(Throwable $e){DatabaseTransaction::rollback($db);throw $e;}
    }
    /** CLI callers must also exclude the actual configured document root. */
    public static function privatePath(string $path,array $publicRoots):string{
        if($path===''||str_contains($path,"\0")||is_link($path))throw new RuntimeException('Invalid private path');
        $parent=realpath(dirname($path));$name=basename($path);
        if($parent===false||in_array($name,['','.','..'],true))throw new RuntimeException('Private directory must exist');
        $full=$parent.DIRECTORY_SEPARATOR.$name;
        foreach($publicRoots as $root){
            $r=realpath($root);
            if($r!==false&&($full===$r||str_starts_with($full,rtrim($r,DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR)))throw new RuntimeException('Public directory forbidden');
        }
        return $full;
    }
    public static function readFile(string $path,int $limit=self::LIMIT+64):string{
        if(!is_file($path)||is_link($path)||!is_readable($path)||filesize($path)>$limit||((fileperms($path)&0077)!==0))throw new RuntimeException('Private readable file required');
        $v=@file_get_contents($path,false,null,0,$limit+1);
        if($v===false||strlen($v)>$limit)throw new RuntimeException('File read failed');
        return $v;
    }
    public static function writeFile(string $path,string $data):void{
        $mask=umask(0077);try{$f=@fopen($path,'x');}finally{umask($mask);}
        if($f===false)throw new RuntimeException('Cannot create new file');
        try{
            if(!chmod($path,0600)||fwrite($f,$data)!==strlen($data)||!fflush($f))throw new RuntimeException('File write failed');
        }catch(Throwable $e){fclose($f);unlink($path);throw $e;}
        fclose($f);
    }
}
