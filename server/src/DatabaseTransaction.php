<?php
declare(strict_types=1);
namespace DanehNegar\Domain;
use PDO;
use RuntimeException;
use InvalidArgumentException;
use Throwable;

/** All writers of a given organization must use the same lock protocol. */
final class DatabaseTransaction {
    public static function configure(PDO $db):void {
        $driver=$db->getAttribute(PDO::ATTR_DRIVER_NAME);
        $db->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
        if($driver==='sqlite'){
            $db->exec('PRAGMA foreign_keys=ON');
            if((int)$db->query('PRAGMA foreign_keys')->fetchColumn()!==1)throw new RuntimeException('Foreign keys required');
            $db->exec('PRAGMA busy_timeout=5000');
        }elseif($driver==='mysql'){
            $db->setAttribute(PDO::ATTR_EMULATE_PREPARES,false);
            $db->setAttribute(PDO::ATTR_STRINGIFY_FETCHES,false);
        }else throw new InvalidArgumentException('Unsupported database driver');
    }
    public static function begin(PDO $db,bool $write,string $organization):void {
        if($db->getAttribute(PDO::ATTR_DRIVER_NAME)==='sqlite'){
            $db->exec($write?'BEGIN IMMEDIATE':'BEGIN');return;
        }
        // Explicit isolation: no stale snapshot before acquiring the writer lock.
        $db->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
        $db->beginTransaction();
        try{
            if($write){
                $s=$db->prepare('SELECT id FROM organizations WHERE id=? FOR UPDATE');
                $s->execute([$organization]);$s->fetchColumn();$s->closeCursor();
            }
        }catch(Throwable $e){self::rollback($db);throw $e;}
    }
    public static function commit(PDO $db):void {
        if($db->getAttribute(PDO::ATTR_DRIVER_NAME)==='sqlite')$db->exec('COMMIT');
        else $db->commit();
    }
    public static function rollback(PDO $db):void {
        if($db->getAttribute(PDO::ATTR_DRIVER_NAME)==='sqlite')$db->exec('ROLLBACK');
        elseif($db->inTransaction())$db->rollBack();
    }
}
