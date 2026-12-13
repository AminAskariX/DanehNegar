<?php
declare(strict_types=1);
namespace App\Services;
use DanehNegar\Domain\WorkspaceAccess;
use DanehNegar\Domain\RoastProfile;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;
use DanehNegar\Domain\DatabaseTransaction;

final class RoastProfiles
{
    private function scope(string $actor,string $org,string $branch,string $action,bool $write,callable $fn):mixed
    {
        $pdo=DB::connection()->getPdo();
        DatabaseTransaction::configure($pdo);DatabaseTransaction::begin($pdo,$write,$org);
        try{
            $m=DB::table('members')->where('organization_id',$org)->where('user_id',$actor)->first();
            if(!$m||!DB::table('branches')->where('organization_id',$org)->where('id',$branch)->exists()||
                !WorkspaceAccess::allows(['organization'=>$m->organization_id,'branch'=>$m->branch_id,'role'=>$m->role,'active'=>(int)$m->active===1],$org,$branch,$action))
                throw new HttpException(403,'دسترسی مجاز نیست.');
            $r=$fn();DatabaseTransaction::commit($pdo);return $r;
        }catch(Throwable $e){DatabaseTransaction::rollback($pdo);throw $e;}
    }
    private function batches(string $org,string $branch)
    {
        return DB::table('operations as o')->join('lots as l',function($j){
            $j->on('o.organization_id','=','l.organization_id')->on('o.branch_id','=','l.branch_id')->on('o.id','=','l.id');
        })->join('movements as mi',function($j){
            $j->on('o.organization_id','=','mi.organization_id')->on('o.branch_id','=','mi.branch_id')->on('o.id','=','mi.operation_id')->where('mi.direction','out');
        })->join('movements as mo',function($j){
            $j->on('o.organization_id','=','mo.organization_id')->on('o.branch_id','=','mo.branch_id')->on('o.id','=','mo.operation_id')->on('l.id','=','mo.lot_id')->where('mo.direction','in');
        })->leftJoin('roast_profiles as p',function($j){
            $j->on('o.organization_id','=','p.organization_id')->on('o.branch_id','=','p.branch_id')->on('o.id','=','p.batch_id');
        })->where('o.organization_id',$org)->where('o.branch_id',$branch)->where('o.action','roast')
            ->select('o.id','l.name','o.recorded_at','mi.quantity_mg as green_mg','mo.quantity_mg as roasted_mg','p.created_at as profile_created_at');
    }
    private function batch(string $org,string $branch,string $id):object
    {
        $row=$this->batches($org,$branch)->where('o.id',$id)->first();
        if(!$row)throw new HttpException(404,'بچ رست یافت نشد.');
        return $row;
    }
    private function stored(string $org,string $branch,string $id):?object
    {
        return DB::table('roast_profiles')->where('organization_id',$org)->where('branch_id',$branch)->where('batch_id',$id)->first();
    }
    private function result(object $batch,?object $p):array
    {
        if(!$p)return ['batch'=>$batch,'profile'=>null];
        $m=json_decode($p->milestones_json,true,512,JSON_THROW_ON_ERROR);
        return ['batch'=>$batch,'profile'=>['samples'=>json_decode($p->samples_json,true,512,JSON_THROW_ON_ERROR),'milestones'=>$m,
            'created_at'=>$p->created_at,'metrics'=>RoastProfile::metrics((int)$batch->green_mg,(int)$batch->roasted_mg,$m)]];
    }
    public function list(string $actor,string $org,string $branch,int $page):array
    {
        return $this->scope($actor,$org,$branch,'read',false,function()use($org,$branch,$page){
            $rows=$this->batches($org,$branch)->orderByDesc('o.recorded_at')->orderByDesc('o.id')->offset(($page-1)*50)->limit(51)->get();
            return ['batches'=>$rows->take(50)->values(),'page'=>$page,'has_more'=>$rows->count()>50];
        });
    }
    public function show(string $actor,string $org,string $branch,string $id):array
    {
        return $this->scope($actor,$org,$branch,'read',false,fn()=>$this->result($this->batch($org,$branch,$id),$this->stored($org,$branch,$id)));
    }
    public function save(string $actor,string $org,string $branch,string $id,array $profile):array
    {
        return $this->scope($actor,$org,$branch,'roast',true,function()use($actor,$org,$branch,$id,$profile){
            $batch=$this->batch($org,$branch,$id);
            $samples=json_encode($profile['samples'],JSON_THROW_ON_ERROR);
            $milestones=json_encode($profile['milestones'],JSON_THROW_ON_ERROR);
            $existing=$this->stored($org,$branch,$id);
            if($existing){
                if($existing->samples_json!==$samples||$existing->milestones_json!==$milestones)throw new HttpException(409,'پروفایل این بچ قبلاً ثبت شده است.');
                return $this->result($batch,$existing);
            }
            DB::table('roast_profiles')->insert(['organization_id'=>$org,'branch_id'=>$branch,'batch_id'=>$id,'actor_id'=>$actor,'samples_json'=>$samples,
                'milestones_json'=>$milestones,'created_at'=>gmdate('Y-m-d\TH:i:s\Z')]);
            return $this->result($this->batch($org,$branch,$id),$this->stored($org,$branch,$id));
        });
    }
}
