<?php
declare(strict_types=1);
namespace App\Services;
use DanehNegar\Domain\WorkspaceAccess;
use DanehNegar\Domain\SensoryAssessment;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;
use DanehNegar\Domain\DatabaseTransaction;
final class SensoryAssessments {
    private function scope(string $actor,string $org,string $branch,string $action,bool $write,callable $fn):mixed{
        $pdo=DB::connection()->getPdo();
        
        DatabaseTransaction::configure($pdo);DatabaseTransaction::begin($pdo,$write,$org);
        try {
            $m=DB::table('members')->where('organization_id',$org)->where('user_id',$actor)->first();
            if(!$m||!DB::table('branches')->where('organization_id',$org)->where('id',$branch)->exists()||
                !WorkspaceAccess::allows(['organization'=>$m->organization_id,'branch'=>$m->branch_id,'role'=>$m->role,'active'=>(int)$m->active===1],$org,$branch,$action))
                throw new HttpException(403,'دسترسی مجاز نیست.');
            $r=$fn();DatabaseTransaction::commit($pdo);return $r;
        }catch(Throwable $e){DatabaseTransaction::rollback($pdo);throw $e;}
    }
    private function query(string $org,string $branch){
        return DB::table('sensory_assessments as a')->join('lots as l',function($j){
            $j->on('a.organization_id','=','l.organization_id')->on('a.branch_id','=','l.branch_id')->on('a.batch_id','=','l.id');
        })->where('a.organization_id',$org)->where('a.branch_id',$branch)
          ->select('a.id','a.batch_id','a.actor_id','a.created_at','a.assessment_json','l.name as batch_name');
    }
    private function present(object $r):array{
        return ['id'=>$r->id,'batch_id'=>$r->batch_id,'batch_name'=>$r->batch_name,'actor_id'=>$r->actor_id,
            'created_at'=>$r->created_at,'assessment'=>json_decode($r->assessment_json,true,512,JSON_THROW_ON_ERROR)];
    }
    public function list(string $actor,string $org,string $branch,int $page,?string $batch):array{
        return $this->scope($actor,$org,$branch,'read',false,function()use($org,$branch,$page,$batch){
            $q=$this->query($org,$branch);
            if($batch!==null)$q->where('a.batch_id',$batch);
            $rows=$q->orderByDesc('a.created_at')->orderByDesc('a.id')->offset(($page-1)*50)->limit(51)->get();
            return ['assessments'=>$rows->take(50)->map(fn($r)=>$this->present($r))->values(),'page'=>$page,'has_more'=>$rows->count()>50];
        });
    }
    public function create(string $actor,string $org,string $branch,string $batch,string $id,array $p):array{
        return $this->scope($actor,$org,$branch,'quality',true,function()use($actor,$org,$branch,$batch,$id,$p){
            if(!DB::table('operations as o')->join('lots as l',function($j){
                $j->on('o.organization_id','=','l.organization_id')->on('o.branch_id','=','l.branch_id')->on('o.id','=','l.id');
            })->where('o.organization_id',$org)->where('o.branch_id',$branch)->where('o.id',$batch)->where('o.action','roast')->exists())
                throw new HttpException(404,'بچ رست یافت نشد.');
            $json=json_encode(SensoryAssessment::normalize($p),JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
            $old=$this->query($org,$branch)->where('a.id',$id)->first();
            if($old){
                if($old->actor_id!==$actor||$old->batch_id!==$batch||$old->assessment_json!==$json)
                    throw new HttpException(409,'شناسه ارزیابی قبلاً استفاده شده است.');
                return ['record'=>$this->present($old)];
            }
            DB::table('sensory_assessments')->insert(['organization_id'=>$org,'branch_id'=>$branch,'id'=>$id,'batch_id'=>$batch,'actor_id'=>$actor,'assessment_json'=>$json,'created_at'=>gmdate('Y-m-d\TH:i:s\Z')]);
            return ['record'=>$this->present($this->query($org,$branch)->where('a.id',$id)->first())];
        });
    }
}
