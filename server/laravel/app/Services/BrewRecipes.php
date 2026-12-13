<?php
declare(strict_types=1);
namespace App\Services;

use DanehNegar\Domain\WorkspaceAccess;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;
use DanehNegar\Domain\DatabaseTransaction;

final class BrewRecipes
{
    private function scope(string $actor,string $org,string $branch,string $action,bool $write,callable $fn):mixed{
        $pdo=DB::connection()->getPdo();
        
        DatabaseTransaction::configure($pdo);DatabaseTransaction::begin($pdo,$write,$org);
        try {
            $m=DB::table('members')->where('organization_id',$org)->where('user_id',$actor)->first();
            if(!$m||!DB::table('branches')->where('organization_id',$org)->where('id',$branch)->exists()||
                !WorkspaceAccess::allows(['organization'=>$m->organization_id,'branch'=>$m->branch_id,'role'=>$m->role,'active'=>(int)$m->active===1],$org,$branch,$action))
                throw new HttpException(403,'دسترسی مجاز نیست.');
            $r=$fn($m);DatabaseTransaction::commit($pdo);return $r;
        }catch(Throwable $e){DatabaseTransaction::rollback($pdo);throw $e;}
    }
    private function query(string $org,string $branch){
        return DB::table('brew_recipes as r')->join('brew_sessions as s',function($j){
            $j->on('r.organization_id','=','s.organization_id')->on('r.branch_id','=','s.branch_id')->on('r.source_operation_id','=','s.operation_id');
        })->join('movements as m',function($j){
            $j->on('r.organization_id','=','m.organization_id')->on('r.branch_id','=','m.branch_id')->on('r.source_operation_id','=','m.operation_id')->where('m.direction','out');
        })->join('lots as l',function($j){
            $j->on('m.organization_id','=','l.organization_id')->on('m.branch_id','=','l.branch_id')->on('m.lot_id','=','l.id');
        })->where('r.organization_id',$org)->where('r.branch_id',$branch)
            ->select('r.source_operation_id','r.title','r.instructions','r.created_at','r.actor_id','s.measurements_json','m.quantity_mg as dose_mg','l.name as source_coffee');
    }
    private function present(object $r):array{
        $p=json_decode($r->measurements_json,true,512,JSON_THROW_ON_ERROR);
        // Observations are provenance, not targets or measurements for another cup.
        return ['id'=>$r->source_operation_id,'title'=>$r->title,'instructions'=>$r->instructions,
            'created_at'=>$r->created_at,'actor_id'=>$r->actor_id,'source_coffee'=>$r->source_coffee,
            'targets'=>['method'=>$p['method'],'dose_mg'=>(int)$r->dose_mg,'water_mg'=>$p['water_mg'],'beverage_mg'=>$p['beverage_mg'],'seconds'=>$p['seconds'],'temperature_centi'=>$p['temperature_centi']],
            'reference_tds_bp'=>$p['tds_bp']];
    }
    public function list(string $actor,string $org,string $branch,int $page,string $search):array{
        return $this->scope($actor,$org,$branch,'read',false,function()use($org,$branch,$page,$search){
            $q=$this->query($org,$branch);
            // Bound literal substring search, no SQL wildcard semantics.
            if($search!=='')$q->whereRaw('instr(r.title, ?) > 0',[$search]);
            $rows=$q->orderByDesc('r.created_at')->orderByDesc('r.source_operation_id')->offset(($page-1)*50)->limit(51)->get();
            return ['recipes'=>$rows->take(50)->map(fn($r)=>$this->present($r))->values(),'page'=>$page,'has_more'=>$rows->count()>50];
        });
    }
    public function create(string $actor,string $org,string $branch,string $source,string $title,string $instructions):array{
        return $this->scope($actor,$org,$branch,'brew',true,function($member)use($actor,$org,$branch,$source,$title,$instructions){
            $session=DB::table('brew_sessions')->where('organization_id',$org)->where('branch_id',$branch)->where('operation_id',$source)->first();
            if(!$session)throw new HttpException(404,'جلسه ثبت‌شده یافت نشد.');
            if($session->actor_id!==$actor&&!in_array($member->role,['owner','manager'],true))throw new HttpException(403,'ساخت دستور از این جلسه مجاز نیست.');
            $existing=$this->query($org,$branch)->where('r.source_operation_id',$source)->first();
            if($existing){
                if($existing->title!==$title||$existing->instructions!==$instructions)throw new HttpException(409,'دستور این جلسه قبلاً ثبت شده است.');
                return ['recipe'=>$this->present($existing)];
            }
            DB::table('brew_recipes')->insert(['organization_id'=>$org,'branch_id'=>$branch,'source_operation_id'=>$source,'actor_id'=>$actor,'title'=>$title,'instructions'=>$instructions,'created_at'=>gmdate('Y-m-d\TH:i:s\Z')]);
            return ['recipe'=>$this->present($this->query($org,$branch)->where('r.source_operation_id',$source)->first())];
        });
    }
}
