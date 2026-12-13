<?php
declare(strict_types=1);
namespace App\Services;

use DanehNegar\Domain\DatabaseTransaction;
use Illuminate\Database\Connection;
use RuntimeException;
use Throwable;

/**
 * Laravel must track MySQL transactions in its own transaction counter.
 * Otherwise a lost connection can cause the framework to retry an isolated
 * query outside the original transaction. SQLite uses its explicit writer lock.
 */
final class ServiceTransaction {
    public static function begin(Connection $connection,bool $write,string $organization):void {
        $pdo=$connection->getPdo();
        if($connection->transactionLevel()!==0||$pdo->inTransaction())throw new RuntimeException('Nested service transaction is not supported');
        DatabaseTransaction::configure($pdo);
        if($connection->getDriverName()==='sqlite'){
            DatabaseTransaction::begin($pdo,$write,$organization);return;
        }
        $pdo->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
        $connection->beginTransaction();
        try{
            if($write)$connection->table('organizations')->where('id',$organization)->lockForUpdate()->first(['id']);
        }catch(Throwable $e){self::rollback($connection);throw $e;}
    }
    public static function commit(Connection $connection):void {
        if($connection->getDriverName()==='sqlite')DatabaseTransaction::commit($connection->getPdo());
        else $connection->commit();
    }
    public static function rollback(Connection $connection):void {
        if($connection->getDriverName()==='sqlite')DatabaseTransaction::rollback($connection->getPdo());
        elseif($connection->transactionLevel()>0)$connection->rollBack();
    }
}
