<?php
declare(strict_types=1);
namespace App\Services;
use DanehNegar\Domain\BrewSession;
use DanehNegar\Domain\WorkspaceAccess;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;
use DanehNegar\Domain\DatabaseTransaction;

final class BrewSessions
{
    private function scope(string $actor,string $org,string $branch,string $action,bool $write,callable $fn):mixed{
        $pdo=DB::connection()->getPdo();
        
        DatabaseTransaction::configure($pdo);DatabaseTransaction::begin($pdo,$write,$org);
        try{
            $m=DB::table('members')->where('organization_id',$org)->where('user_id',$actor)->first();
            if(!$m||!DB::table('branches')->where('organization_id',$org)->where('id',$branch)->exists()||
                !WorkspaceAccess::allows(['organization'=>$m->organization_id,'branch'=>$m->branch_id,'role'=>$m->role,'active'=>(int)$m->active===1],$org,$branch,$action))
                throw new HttpException(403,'دسترسی مجاز نیست.');
            $r=$fn($m);DatabaseTransaction::commit($pdo);return $r;
        }catch(Throwable $e){DatabaseTransaction::rollback($pdo);throw $e;}
    }
    private function query(string $org,string $branch){
        return DB::table('operations as o')->join('movements as m',function($j){
            $j->on('o.organization_id','=','m.organization_id')->on('o.branch_id','=','m.branch_id')->on('o.id','=','m.operation_id')->where('m.direction','out');
        })->join('lots as l',function($j){
            $j->on('m.organization_id','=','l.organization_id')->on('m.branch_id','=','l.branch_id')->on('m.lot_id','=','l.id');
        })->leftJoin('brew_sessions as s',function($j){
            $j->on('o.organization_id','=','s.organization_id')->on('o.branch_id','=','s.branch_id')->on('o.id','=','s.operation_id');
        })->where('o.organization_id',$org)->where('o.branch_id',$branch)->where('o.action','brew')->whereNotExists(function($q){$q->selectRaw('1')->from('cafe_sales as cs')->whereColumn('cs.organization_id','o.organization_id')->whereColumn('cs.branch_id','o.branch_id')->whereColumn('cs.id','o.id');})->whereNotExists(function($q){$q->selectRaw('1')->from('cafe_orders as co')->whereColumn('co.organization_id','o.organization_id')->whereColumn('co.branch_id','o.branch_id')->whereColumn('co.id','o.id');})
          ->select('o.id','o.actor_id','o.recorded_at','l.name','l.id as lot_id','m.quantity_mg as dose_mg','m.value_rial as coffee_cost_rial','s.created_at as session_created_at');
    }
    private function operation(string $org,string $branch,string $id):object{
        $r=$this->query($org,$branch)->where('o.id',$id)->first();
        if(!$r)throw new HttpException(404,'مصرف دم‌آوری یافت نشد.');
        return $r;
    }
    private function stored(string $org,string $branch,string $id):?object{
        return DB::table('brew_sessions')->where('organization_id',$org)->where('branch_id',$branch)->where('operation_id',$id)->first();
    }
    private function result(object $op,?object $s):array{
        if(!$s)return ['operation'=>$op,'session'=>null];
        $p=json_decode($s->measurements_json,true,512,JSON_THROW_ON_ERROR);
        return ['operation'=>$op,'session'=>['measurements'=>$p,'created_at'=>$s->created_at,'actor_id'=>$s->actor_id,'metrics'=>BrewSession::metrics((int)$op->dose_mg,$p)]];
    }
    public function list(string $actor,string $org,string $branch,int $page):array{
        return $this->scope($actor,$org,$branch,'read',false,function()use($org,$branch,$page){
            $rows=$this->query($org,$branch)->orderByDesc('o.recorded_at')->orderByDesc('o.id')->offset(($page-1)*50)->limit(51)->get();
            return ['operations'=>$rows->take(50)->values(),'page'=>$page,'has_more'=>$rows->count()>50];
        });
    }
    public function show(string $actor,string $org,string $branch,string $id):array{
        return $this->scope($actor,$org,$branch,'read',false,fn()=>$this->result($this->operation($org,$branch,$id),$this->stored($org,$branch,$id)));
    }
    public function save(string $actor,string $org,string $branch,string $id,array $p):array{
        return $this->scope($actor,$org,$branch,'brew',true,function($member)use($actor,$org,$branch,$id,$p){
            $op=$this->operation($org,$branch,$id);
            if($op->actor_id!==$actor&&!in_array($member->role,['owner','manager'],true))throw new HttpException(403,'ثبت اندازه‌گیری این عملیات مجاز نیست.');
            $normalized=BrewSession::normalize($p,(int)$op->dose_mg);
            $json=json_encode($normalized,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
            $s=$this->stored($org,$branch,$id);
            if($s){
                if($s->measurements_json!==$json)throw new HttpException(409,'اندازه‌گیری این مصرف قبلاً ثبت شده است.');
                return $this->result($op,$s);
            }
            DB::table('brew_sessions')->insert(['organization_id'=>$org,'branch_id'=>$branch,'operation_id'=>$id,'actor_id'=>$actor,'measurements_json'=>$json,'created_at'=>gmdate('Y-m-d\TH:i:s\Z')]);
            return $this->result($this->operation($org,$branch,$id),$this->stored($org,$branch,$id));
        });
    }
}
