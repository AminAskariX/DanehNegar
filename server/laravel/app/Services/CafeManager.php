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
    public function index(string $actor,string $org,string $branch,int $page,bool $archived=false):array{
        return $this->scope($actor,$org,$branch,'read',false,function()use($org,$branch,$page,$archived){
            $rows=DB::table('cafe_menu as c')->join('lots as l',function($j){$j->on('c.organization_id','=','l.organization_id')->on('c.branch_id','=','l.branch_id')->on('c.lot_id','=','l.id');})->leftJoin('cafe_menu_retirements as rt',function($j){$j->on('c.organization_id','=','rt.organization_id')->on('c.branch_id','=','rt.branch_id')->on('c.id','=','rt.menu_id');})->where('c.organization_id',$org)->where('c.branch_id',$branch)->when(!$archived,fn($q)=>$q->whereNull('rt.menu_id'))->orderBy('c.name')->orderBy('c.id')->offset(($page-1)*50)->limit(51)->get(['c.id','c.name','c.lot_id','c.dose_mg','c.price_rial','c.extra_rial','l.name as coffee_name','l.quantity_mg','l.value_rial','rt.created_at as retired_at','rt.successor_id']);
            $sales=$this->table('cafe_sales',$org,$branch)->orderByDesc('created_at')->orderByDesc('id')->limit(51)->get(['result_json']);
            $recipes=$this->table('cafe_menu_ingredients',$org,$branch)->whereIn('menu_id',$rows->take(50)->pluck('id'))->orderBy('ingredient_id')->get(['menu_id','ingredient_id','quantity'])->groupBy('menu_id');
            foreach($rows as $row)$row->ingredients=$recipes->get($row->id,collect())->values();
            $orders=$this->table('cafe_orders',$org,$branch)->orderByDesc('created_at')->orderByDesc('id')->limit(51)->get(['result_json']);
            return ['recent_orders'=>$orders->take(50)->map(fn($r)=>json_decode($r->result_json,true,512,JSON_THROW_ON_ERROR))->values(),'orders_has_more'=>$orders->count()>50,'menu'=>$rows->take(50)->values(),'page'=>$page,'has_more'=>$rows->count()>50,'recent_sales'=>$sales->take(50)->map(fn($r)=>json_decode($r->result_json,true,512,JSON_THROW_ON_ERROR))->values(),'sales_has_more'=>$sales->count()>50];
        });
    }
    public function create(string $actor,string $org,string $branch,string $id,array $p,array $recipe=[],?string $previous=null):array{
        return $this->scope($actor,$org,$branch,'receive',true,function()use($actor,$org,$branch,$id,$p,$recipe,$previous){
            $old=$this->table('cafe_menu',$org,$branch)->where('id',$id)->first();
            if($old){
                if($old->actor_id!==$actor||$old->name!==$p['name']||$old->lot_id!==$p['lot_id']||(int)$old->dose_mg!==$p['dose_mg']||(int)$old->price_rial!==$p['price_rial']||(int)$old->extra_rial!==$p['extra_rial'])throw new HttpException(409,'شناسه منو قبلاً استفاده شده است.');
                $stored=$this->table('cafe_menu_ingredients',$org,$branch)->where('menu_id',$id)->orderBy('ingredient_id')->get(['ingredient_id','quantity'])->map(fn($r)=>['ingredient_id'=>$r->ingredient_id,'quantity'=>(int)$r->quantity])->all();
                if($stored!==$recipe)throw new HttpException(409,'دستور مواد اولیه متفاوت است.');
                $link=$this->table('cafe_menu_retirements',$org,$branch)->where('successor_id',$id)->first();
                if(($link->menu_id??null)!==$previous)throw new HttpException(409,'نسخه پیشین متفاوت است.');
                return ['menu_id'=>$id];
            }
            if($previous!==null){
                if($previous===$id||!$this->table('cafe_menu',$org,$branch)->where('id',$previous)->exists())throw new HttpException(404,'نسخه پیشین یافت نشد.');
                if($this->table('cafe_menu_retirements',$org,$branch)->where('menu_id',$previous)->exists())throw new HttpException(409,'نسخه پیشین دیگر فعال نیست.');
            }
            if(!$this->table('lots',$org,$branch)->where('id',$p['lot_id'])->where('kind','roasted')->exists())throw new HttpException(404,'محموله قهوه رست‌شده یافت نشد.');
            DB::table('cafe_menu')->insert(['organization_id'=>$org,'branch_id'=>$branch,'id'=>$id,'actor_id'=>$actor,'created_at'=>gmdate('Y-m-d\TH:i:s\Z')]+$p);
            foreach($recipe as $r){
                if(!$this->table('ingredients',$org,$branch)->where('id',$r['ingredient_id'])->exists())throw new HttpException(404,'ماده اولیه یافت نشد.');
                DB::table('cafe_menu_ingredients')->insert(['organization_id'=>$org,'branch_id'=>$branch,'menu_id'=>$id]+$r);
            }
            if($previous!==null)DB::table('cafe_menu_retirements')->insert(['organization_id'=>$org,'branch_id'=>$branch,'menu_id'=>$previous,'successor_id'=>$id,'actor_id'=>$actor,'created_at'=>gmdate('Y-m-d\TH:i:s\Z')]);
            return ['menu_id'=>$id];
        });
    }
    public function archive(string $actor,string $org,string $branch,string $id):array{
        return $this->scope($actor,$org,$branch,'receive',true,function()use($actor,$org,$branch,$id){
            if(!$this->table('cafe_menu',$org,$branch)->where('id',$id)->exists())throw new HttpException(404,'منو یافت نشد.');
            $old=$this->table('cafe_menu_retirements',$org,$branch)->where('menu_id',$id)->first();
            if($old){if($old->successor_id!==null||$old->actor_id!==$actor)throw new HttpException(409,'منو قبلاً بازنشسته شده است.');}
            else DB::table('cafe_menu_retirements')->insert(['organization_id'=>$org,'branch_id'=>$branch,'menu_id'=>$id,'successor_id'=>null,'actor_id'=>$actor,'created_at'=>gmdate('Y-m-d\TH:i:s\Z')]);
            return ['menu_id'=>$id];
        });
    }

    public function ingredients(string $actor,string $org,string $branch):array{
        return $this->scope($actor,$org,$branch,'read',false,function()use($org,$branch){
            return ['ingredients'=>$this->table('ingredients',$org,$branch)->orderBy('name')->orderBy('id')->get(),
                'recent_receipts'=>$this->table('ingredient_receipts',$org,$branch)->orderByDesc('created_at')->orderByDesc('id')->limit(50)->get(),
                'recent_consumption'=>DB::table('ingredient_consumption')->where('ingredient_consumption.organization_id',$org)->where('ingredient_consumption.branch_id',$branch)->join('cafe_orders as o',function($j){$j->on('ingredient_consumption.organization_id','=','o.organization_id')->on('ingredient_consumption.branch_id','=','o.branch_id')->on('ingredient_consumption.order_id','=','o.id');})->orderByDesc('o.created_at')->orderByDesc('o.id')->orderBy('ingredient_consumption.ingredient_id')->limit(50)->get(['ingredient_consumption.*','o.created_at'])];
        });
    }
    public function ingredient(string $actor,string $org,string $branch,string $id,string $name,string $unit):array{
        return $this->scope($actor,$org,$branch,'receive',true,function()use($org,$branch,$id,$name,$unit){
            $old=$this->table('ingredients',$org,$branch)->where('id',$id)->first();
            if($old){if($old->name!==$name||$old->unit!==$unit)throw new HttpException(409,'شناسه ماده تکراری است.');}
            else DB::table('ingredients')->insert(['organization_id'=>$org,'branch_id'=>$branch,'id'=>$id,'name'=>$name,'unit'=>$unit,'quantity'=>0,'value_rial'=>0]);
            return ['ingredient_id'=>$id];
        });
    }
    public function receiveIngredient(string $actor,string $org,string $branch,string $id,string $ingredient,int $quantity,int $value):array{
        return $this->scope($actor,$org,$branch,'receive',true,function()use($actor,$org,$branch,$id,$ingredient,$quantity,$value){
            $old=$this->table('ingredient_receipts',$org,$branch)->where('id',$id)->first();
            if($old){
                if($old->actor_id!==$actor||$old->ingredient_id!==$ingredient||(int)$old->quantity!==$quantity||(int)$old->value_rial!==$value)throw new HttpException(409,'شناسه رسید تکراری است.');
                return ['receipt_id'=>$id];
            }
            $r=$this->table('ingredients',$org,$branch)->where('id',$ingredient)->first();
            if(!$r)throw new HttpException(404,'ماده اولیه یافت نشد.');
            $this->table('ingredients',$org,$branch)->where('id',$ingredient)->update(['quantity'=>InventoryMath::add((int)$r->quantity,$quantity),'value_rial'=>InventoryMath::add((int)$r->value_rial,$value)]);
            DB::table('ingredient_receipts')->insert(['organization_id'=>$org,'branch_id'=>$branch,'id'=>$id,'ingredient_id'=>$ingredient,'actor_id'=>$actor,'quantity'=>$quantity,'value_rial'=>$value,'created_at'=>gmdate('Y-m-d\TH:i:s\Z')]);
            return ['receipt_id'=>$id];
        });
    }
}

