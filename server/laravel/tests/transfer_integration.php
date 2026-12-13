<?php
declare(strict_types=1);
if(getenv('DN_HTTP_TEST')!=='1')throw new RuntimeException('Fixture only');
require __DIR__.'/../vendor/autoload.php';
$app=require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;
use DanehNegar\Domain\SqliteTransfer;
use DanehNegar\Domain\SqliteInventory;
use App\Services\CafeManager;
function check(bool $ok,string $why):void{if(!$ok)throw new RuntimeException($why);}
function emptyDestination(PDO $db):void{
    foreach(SqliteTransfer::TABLES as $t)check((int)$db->query('SELECT COUNT(*) FROM '.$t)->fetchColumn()===0,'Destination not empty: '.$t);
}
$backup=$argv[1]??throw new RuntimeException('Fixture required');
$db=DB::connection()->getPdo();
$hash=hash_file('sha256',$backup);
$dry=SqliteTransfer::run($backup,$db);
check($dry['dry_run']&&$dry['total_rows']>20,'Dry run failed');
emptyDestination($db);
$bad=$backup.'.invalid';
try{
    if(!copy($backup,$bad))throw new RuntimeException('Fixture copy failed');
    $badDb=new PDO('sqlite:'.$bad);$badDb->exec("UPDATE users SET name='".str_repeat('x',201)."' WHERE id='viewer'");unset($badDb);
    $failed=false;
    try{SqliteTransfer::run($bad,$db,false);}catch(PDOException|RuntimeException $e){$failed=true;}
    check($failed,'Invalid target row accepted');emptyDestination($db);
}finally{if(is_file($bad))unlink($bad);}
$r=SqliteTransfer::run($backup,$db,false);
check(!$r['dry_run']&&$dry['tables']===$r['tables'],'Manifest mismatch');
check(hash_file('sha256',$backup)===$hash,'Source changed');
$s=new SqliteInventory($db);$lot=$s->listLots('other','b','main')[0];
check($lot['quantity_mg']===64000&&$lot['value_rial']===640000&&$lot['name']==='قهوه ایران','Coffee data mismatch');
$c=new CafeManager();$stock=$c->ingredients('other','b','main');
$milk=$stock['ingredients'][0];check((int)$milk->quantity===500000&&(int)$milk->value_rial===250000,'Ingredient mismatch');
$replay=$s->cafeOrder('other','b','main','sale',[['menu_id'=>'latte','cups'=>2]]);
check($replay['coffee_cost_rial']===360000&&$replay['ingredient_cost_rial']===200000,'Receipt mismatch');
$hashRow=$db->query("SELECT password FROM users WHERE id='other'")->fetchColumn();
check(password_verify('only-for-ci-password',$hashRow),'Password hash lost');
$failed=false;
try{SqliteTransfer::run($backup,$db,false);}catch(RuntimeException $e){$failed=str_contains($e->getMessage(),'Destination is not empty');}
check($failed,'Nonempty destination not rejected');
echo "PASS SQLite transfer dry-run, rollback, digest, preserved credentials/receipt, and nonempty destination rejection\n";
