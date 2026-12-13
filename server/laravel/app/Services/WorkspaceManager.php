<?php
declare(strict_types=1);
namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;
use DanehNegar\Domain\DatabaseTransaction;

final class WorkspaceManager
{
    /** Run the authorization and changes under the same SQLite transaction. */
    private function scoped(string $actor,string $organization,bool $write,callable $fn):mixed
    {
        $pdo=DB::connection()->getPdo();
        DatabaseTransaction::configure($pdo);DatabaseTransaction::begin($pdo,$write,$organization);
        try {
            $owner=DB::table('members')->where('organization_id',$organization)
                ->where('user_id',$actor)->where('role','owner')->whereNull('branch_id')->where('active',1)->exists();
            if(!$owner)throw new HttpException(403,'دسترسی مدیریت سازمان مجاز نیست.');
            $result=$fn();
            DatabaseTransaction::commit($pdo);
            return $result;
        }catch(Throwable $e){DatabaseTransaction::rollback($pdo);throw $e;}
    }
    private function audit(string $actor,string $org,string $action,array $details):void
    {
        DB::table('workspace_audit')->insert(['organization_id'=>$org,'actor_id'=>$actor,'action'=>$action,
            'details'=>json_encode($details,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE),'created_at'=>now('UTC')]);
    }
    public function overview(string $actor,string $org):array
    {
        return $this->scoped($actor,$org,false,function()use($org){
            return [
                'organization'=>DB::table('organizations')->where('id',$org)->first(['id','name']),
                'branches'=>DB::table('branches')->where('organization_id',$org)->orderBy('id')->get(['id','name']),
                'members'=>DB::table('members as m')->join('users as u','u.id','=','m.user_id')
                    ->where('m.organization_id',$org)->orderBy('u.name')->orderBy('u.id')
                    ->get(['m.user_id','u.name','u.email','m.branch_id','m.role','m.active']),
                'audit'=>DB::table('workspace_audit')->where('organization_id',$org)->orderByDesc('id')->limit(30)
                    ->get(['id','actor_id','action','details','created_at'])
            ];
        });
    }
    public function rename(string $actor,string $org,string $name):array
    {
        return $this->scoped($actor,$org,true,function()use($actor,$org,$name){
            DB::table('organizations')->where('id',$org)->update(['name'=>$name]);
            $this->audit($actor,$org,'organization.rename',['name'=>$name]);
            return ['id'=>$org,'name'=>$name];
        });
    }
    public function createBranch(string $actor,string $org,string $name):array
    {
        return $this->scoped($actor,$org,true,function()use($actor,$org,$name){
            $id=(string)Str::uuid();
            DB::table('branches')->insert(['organization_id'=>$org,'id'=>$id,'name'=>$name]);
            $this->audit($actor,$org,'branch.create',['branch_id'=>$id,'name'=>$name]);
            return ['id'=>$id,'name'=>$name];
        });
    }
    public function updateMember(string $actor,string $org,string $target,string $branch,string $role,bool $active):array
    {
        return $this->scoped($actor,$org,true,function()use($actor,$org,$target,$branch,$role,$active){
            if(!in_array($role,['manager','roaster','barista','viewer'],true))throw new HttpException(422,'نقش نامعتبر است.');
            $current=DB::table('members')->where('organization_id',$org)->where('user_id',$target)->first();
            if(!$current)throw new HttpException(404,'عضو یافت نشد.');
            if($current->role==='owner'||$target===$actor)throw new HttpException(409,'تغییر عضویت مالک مجاز نیست.');
            if(!DB::table('branches')->where('organization_id',$org)->where('id',$branch)->exists())throw new HttpException(422,'شعبه نامعتبر است.');
            $new=['branch_id'=>$branch,'role'=>$role,'active'=>$active?1:0];
            DB::table('members')->where('organization_id',$org)->where('user_id',$target)->update($new);
            $this->audit($actor,$org,'member.update',['user_id'=>$target,'before'=>['branch_id'=>$current->branch_id,'role'=>$current->role,'active'=>(int)$current->active],'after'=>$new]);
            return ['user_id'=>$target,...$new];
        });
    }
}
