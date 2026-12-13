<?php
declare(strict_types=1);
namespace App\Services;
use DanehNegar\Domain\WorkspaceAccess;
use DanehNegar\Domain\WaterProfile;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;
use DanehNegar\Domain\DatabaseTransaction;
final class WaterProfiles {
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
    private function query(string $org,string $branch){return DB::table('water_profiles')->where('organization_id',$org)->where('branch_id',$branch);}
    private function present(object $r):array{
        $p=json_decode($r->profile_json,true,512,JSON_THROW_ON_ERROR);
        return ['id'=>$r->id,'actor_id'=>$r->actor_id,'created_at'=>$r->created_at,'profile'=>$p,'metrics'=>WaterProfile::metrics($p['concentrations'])];
    }
    public function list(string $actor,string $org,string $branch,int $page):array{
        return $this->scope($actor,$org,$branch,'read',false,function()use($org,$branch,$page){
            $rows=$this->query($org,$branch)->orderByDesc('created_at')->orderByDesc('id')->offset(($page-1)*50)->limit(51)->get();
            return ['profiles'=>$rows->take(50)->map(fn($r)=>$this->present($r))->values(),'page'=>$page,'has_more'=>$rows->count()>50];
        });
    }
    public function create(string $actor,string $org,string $branch,string $id,array $p):array{
        return $this->scope($actor,$org,$branch,'quality',true,function()use($actor,$org,$branch,$id,$p){
            $json=json_encode(WaterProfile::normalize($p),JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
            $old=$this->query($org,$branch)->where('id',$id)->first();
            if($old){
                if($old->actor_id!==$actor||$old->profile_json!==$json)throw new HttpException(409,'شناسه پروفایل قبلاً استفاده شده است.');
                return ['record'=>$this->present($old)];
            }
            DB::table('water_profiles')->insert(['organization_id'=>$org,'branch_id'=>$branch,'id'=>$id,'actor_id'=>$actor,'profile_json'=>$json,'created_at'=>gmdate('Y-m-d\TH:i:s\Z')]);
            return ['record'=>$this->present($this->query($org,$branch)->where('id',$id)->first())];
        });
    }
}
