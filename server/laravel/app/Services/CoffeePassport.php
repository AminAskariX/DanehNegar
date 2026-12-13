<?php
declare(strict_types=1);
namespace App\Services;
use DanehNegar\Domain\WorkspaceAccess;
use DanehNegar\Domain\CoffeeOrigin;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;
use DanehNegar\Domain\DatabaseTransaction;
final class CoffeePassport {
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
    private function table(string $table,string $org,string $branch){
        return DB::table($table)->where('organization_id',$org)->where('branch_id',$branch);
    }
    private function node(string $org,string $branch,string $id):?array{
        $lot=$this->table('lots',$org,$branch)->where('id',$id)->first(['id','name','kind','quantity_mg','value_rial']);
        if(!$lot)return null;
        $op=$this->table('operations',$org,$branch)->where('id',$id)->first(['action','recorded_at']);
        $out=$this->table('movements',$org,$branch)->where('operation_id',$id)->where('lot_id',$id)->where('direction','in')->first(['quantity_mg','value_rial']);
        if(!$op||!$out||!in_array($op->action,['receive','roast','blend'],true))throw new HttpException(409,'گردش تولید محموله ناقص است.');
        $origin=$op->action==='receive'?$this->table('coffee_origins',$org,$branch)->where('lot_id',$id)->first(['origin_json','created_at']):null;
        $parents=$this->table('movements',$org,$branch)->where('operation_id',$id)->where('direction','out')->orderBy('lot_id')->limit(31)->get(['lot_id','quantity_mg','value_rial']);
        if(($op->action==='receive'&&$parents->count()!==0)||($op->action==='roast'&&$parents->count()!==1)||($op->action==='blend'&&($parents->count()<2||$parents->count()>30)))throw new HttpException(409,'روابط تولید محموله نامعتبر است.');
        return ['lot'=>$lot,'action'=>$op->action,'recorded_at'=>$op->recorded_at,'original'=>$out,'origin'=>$origin?['declaration'=>json_decode($origin->origin_json,true,512,JSON_THROW_ON_ERROR),'recorded_at'=>$origin->created_at]:null,'parents'=>$parents];
    }
    public function list(string $actor,string $org,string $branch,int $page,string $search):array{
        return $this->scope($actor,$org,$branch,'read',false,function()use($org,$branch,$page,$search){
            $q=$this->table('lots',$org,$branch);
            if($search!=='')$q->whereRaw('instr(name, ?) > 0',[$search]);
            $rows=$q->orderBy('name')->orderBy('id')->offset(($page-1)*50)->limit(51)->get(['id','name','kind','quantity_mg']);
            return ['lots'=>$rows->take(50)->values(),'page'=>$page,'has_more'=>$rows->count()>50];
        });
    }
    public function show(string $actor,string $org,string $branch,string $id):array{
        return $this->scope($actor,$org,$branch,'read',false,function()use($org,$branch,$id){
            $queue=[$id];$seen=[$id=>true];$nodes=[];$edges=[];
            // Bound traversal and fail explicitly, never present an incomplete ancestry as complete.
            for($i=0;$i<count($queue);$i++){
                $n=$this->node($org,$branch,$queue[$i]);
                if(!$n)throw new HttpException($i===0?404:409,'محموله یا منشأ آن یافت نشد.');
                $nodes[]=$n;
                foreach($n['parents'] as $p){
                    $edges[]=['from'=>$p->lot_id,'to'=>$queue[$i],'quantity_mg'=>$p->quantity_mg,'value_rial'=>$p->value_rial];
                    if(!isset($seen[$p->lot_id])){$seen[$p->lot_id]=true;$queue[]=$p->lot_id;}
                    if(count($queue)>150||count($edges)>500)throw new HttpException(422,'زنجیره بیش از ظرفیت نمایش است.');
                }
            }
            // Detect cycles even when a shared ancestor appears in several paths.
            $indegree=array_fill_keys($queue,0);$next=[];
            foreach($edges as $e){$indegree[$e['to']]++;$next[$e['from']][]=$e['to'];}
            $ready=[];foreach($indegree as $k=>$v)if($v===0)$ready[]=$k;
            for($i=0;$i<count($ready);$i++)foreach($next[$ready[$i]]??[] as $child)if(--$indegree[$child]===0)$ready[]=$child;
            if(count($ready)!==count($nodes))throw new HttpException(409,'چرخه نامعتبر در روابط تولید.');
            $moves=DB::table('movements as m')->join('operations as o',function($j){
                $j->on('m.organization_id','=','o.organization_id')->on('m.branch_id','=','o.branch_id')->on('m.operation_id','=','o.id');
             })->leftJoin('cafe_sales as cs',function($j){
                $j->on('m.organization_id','=','cs.organization_id')->on('m.branch_id','=','cs.branch_id')->on('m.operation_id','=','cs.id');
             })->leftJoin('cafe_orders as co',function($j){
                $j->on('m.organization_id','=','co.organization_id')->on('m.branch_id','=','co.branch_id')->on('m.operation_id','=','co.id');
            })->where('m.organization_id',$org)->where('m.branch_id',$branch)->where('m.lot_id',$id)->where('m.direction','out')
              ->orderByDesc('o.recorded_at')->orderByDesc('o.id')->limit(51)->select('o.id','o.recorded_at','m.quantity_mg','m.value_rial')->selectRaw("CASE WHEN cs.id IS NOT NULL OR co.id IS NOT NULL THEN 'cafe_sale' ELSE o.action END as action")->get();
            $quality=$this->table('sensory_assessments',$org,$branch)->where('batch_id',$id)->orderByDesc('created_at')->orderByDesc('id')->limit(5)->get(['id','assessment_json','created_at'])->map(fn($r)=>['id'=>$r->id,'created_at'=>$r->created_at,'assessment'=>json_decode($r->assessment_json,true,512,JSON_THROW_ON_ERROR)]);
            $hasProfile=$this->table('roast_profiles',$org,$branch)->where('batch_id',$id)->exists();
            return ['root_id'=>$id,'nodes'=>$nodes,'edges'=>$edges,'recent_consumption'=>$moves->take(50)->values(),'consumption_has_more'=>$moves->count()>50,'has_roast_profile'=>$hasProfile,'recent_sensory'=>$quality];
        });
    }
    public function declare(string $actor,string $org,string $branch,string $id,array $p):array{
        return $this->scope($actor,$org,$branch,'receive',true,function()use($actor,$org,$branch,$id,$p){
            $n=$this->node($org,$branch,$id);
            if(!$n||$n['action']!=='receive')throw new HttpException(404,'فقط محموله ورودی قابل ثبت منشأ است.');
            $json=json_encode(CoffeeOrigin::normalize($p),JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
            $old=$this->table('coffee_origins',$org,$branch)->where('lot_id',$id)->first();
            if($old){
                if($old->origin_json!==$json||$old->actor_id!==$actor)throw new HttpException(409,'اطلاعات منشأ قبلاً ثبت شده است.');
                return ['origin'=>$n['origin']];
            }
            DB::table('coffee_origins')->insert(['organization_id'=>$org,'branch_id'=>$branch,'lot_id'=>$id,'actor_id'=>$actor,'origin_json'=>$json,'created_at'=>gmdate('Y-m-d\TH:i:s\Z')]);
            return ['origin'=>$this->node($org,$branch,$id)['origin']];
        });
    }
}
