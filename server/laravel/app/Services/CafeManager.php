<?php
declare(strict_types=1);
namespace App\Services;
use DanehNegar\Domain\WorkspaceAccess;
use DanehNegar\Domain\InventoryMath;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;
final class CafeManager {
    private function scope(string $actor,string $org,string $branch,string $action,bool $write,callable $fn):mixed{
        $pdo=DB::connection()->getPdo();$pdo->exec('PRAGMA busy_timeout=5000');$pdo->exec($write?'BEGIN IMMEDIATE':'BEGIN');
        try{
            $m=DB::table('members')->where('organization_id',$org)->where('user_id',$actor)->first();
            if(!$m||!DB::table('branches')->where('organization_id',$org)->where('id',$branch)->exists()||
                !WorkspaceAccess::allows(['organization'=>$m->organization_id,'branch'=>$m->branch_id,'role'=>$m->role,'active'=>(int)$m->active===1],$org,$branch,$action))throw new HttpException(403,'دسترسی مجاز نیست.');
            $r=$fn();$pdo->exec('COMMIT');return $r;
        }catch(Throwable $e){$pdo->exec('ROLLBACK');throw $e;}
    }
    private function table(string $table,string $org,string $branch){return DB::table($table)->where('organization_id',$org)->where('branch_id',$branch);}
    public function index(string $actor,string $org,string $branch,int $page):array{
        return $this->scope($actor,$org,$branch,'read',false,function()use($org,$branch,$page){
            $rows=DB::table('cafe_menu as c')->join('lots as l',function($j){$j->on('c.organization_id','=','l.organization_id')->on('c.branch_id','=','l.branch_id')->on('c.lot_id','=','l.id');})->where('c.organization_id',$org)->where('c.branch_id',$branch)->orderBy('c.name')->orderBy('c.id')->offset(($page-1)*50)->limit(51)->get(['c.id','c.name','c.lot_id','c.dose_mg','c.price_rial','c.extra_rial','l.name as coffee_name','l.quantity_mg','l.value_rial']);
            $sales=$this->table('cafe_sales',$org,$branch)->orderByDesc('created_at')->orderByDesc('id')->limit(51)->get(['result_json']);
            $orders=$this->table('cafe_orders',$org,$branch)->orderByDesc('created_at')->orderByDesc('id')->limit(51)->get(['result_json']);
            return ['recent_orders'=>$orders->take(50)->map(fn($r)=>json_decode($r->result_json,true,512,JSON_THROW_ON_ERROR))->values(),'orders_has_more'=>$orders->count()>50,'menu'=>$rows->take(50)->values(),'page'=>$page,'has_more'=>$rows->count()>50,'recent_sales'=>$sales->take(50)->map(fn($r)=>json_decode($r->result_json,true,512,JSON_THROW_ON_ERROR))->values(),'sales_has_more'=>$sales->count()>50];
        });
    }
    public function create(string $actor,string $org,string $branch,string $id,array $p):array{
        return $this->scope($actor,$org,$branch,'receive',true,function()use($actor,$org,$branch,$id,$p){
            $old=$this->table('cafe_menu',$org,$branch)->where('id',$id)->first();
            if($old){
                if($old->actor_id!==$actor||$old->name!==$p['name']||$old->lot_id!==$p['lot_id']||(int)$old->dose_mg!==$p['dose_mg']||(int)$old->price_rial!==$p['price_rial']||(int)$old->extra_rial!==$p['extra_rial'])throw new HttpException(409,'شناسه منو قبلاً استفاده شده است.');
                return ['menu_id'=>$id];
            }
            if(!$this->table('lots',$org,$branch)->where('id',$p['lot_id'])->where('kind','roasted')->exists())throw new HttpException(404,'محموله قهوه رست‌شده یافت نشد.');
            DB::table('cafe_menu')->insert(['organization_id'=>$org,'branch_id'=>$branch,'id'=>$id,'actor_id'=>$actor,'created_at'=>gmdate('Y-m-d\TH:i:s\Z')]+$p);
            return ['menu_id'=>$id];
        });
    }
}
