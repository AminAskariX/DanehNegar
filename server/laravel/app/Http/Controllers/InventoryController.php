<?php
declare(strict_types=1);
namespace App\Http\Controllers;

use DanehNegar\Domain\SqliteInventory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use PDOException;
use RuntimeException;

final class InventoryController
{
    private function store():SqliteInventory {
        return new SqliteInventory(DB::connection()->getPdo());
    }

    private function response(callable $fn) {
        try {
            return response()->json($fn())->header('Cache-Control','no-store');
        } catch (InvalidArgumentException $e) {
            return response()->json(['message'=>'داده‌های عملیات نامعتبر است.'],422)->header('Cache-Control','no-store');
        } catch (PDOException $e) {
            if (in_array((int)($e->errorInfo[1]??0),[5,6],true)) {
                return response()->json(['message'=>'پایگاه داده مشغول است؛ با همان شناسه دوباره تلاش کنید.'],503)->header('Retry-After','2')->header('Cache-Control','no-store');
            }
            report($e);
            return response()->json(['message'=>'خطای داخلی ثبت داده.'],500)->header('Cache-Control','no-store');
        } catch (RuntimeException $e) {
            $status=match($e->getMessage()){
                'Forbidden'=>403,
                'Lot not found in workspace','Operation not found'=>404,
                'Insufficient or incompatible stock','Operation id conflict'=>409,
                default=>500
            };
            if($status===500)report($e);
            $message=match($status){403=>'دسترسی مجاز نیست.',404=>'رکورد در این فضای کار یافت نشد.',409=>'موجودی یا شناسه عملیات با وضعیت فعلی سازگار نیست.',default=>'خطای داخلی ثبت داده.'};
            return response()->json(['message'=>$message],$status)->header('Cache-Control','no-store');
        }
    }

    public function workspaces(Request $request) {
        $id=(string)$request->user()->getAuthIdentifier();
        $rows=DB::table('members as m')->join('branches as b','b.organization_id','=','m.organization_id')
            ->join('organizations as o','o.id','=','m.organization_id')->where('m.user_id',$id)->where('m.active',1)
            ->where(function($q){$q->whereColumn('m.branch_id','b.id')->orWhere(function($q){$q->where('m.role','owner')->whereNull('m.branch_id');});})
            ->select('m.organization_id','o.name as organization_name','b.id as branch_id','b.name as branch_name','m.role')->orderBy('m.organization_id')->orderBy('b.id')->get();
        return response()->json(['workspaces'=>$rows])->header('Cache-Control','no-store');
    }

    public function lots(Request $request,string $organization,string $branch) {
        return $this->response(fn()=>['lots'=>$this->store()->listLots((string)$request->user()->getAuthIdentifier(),$organization,$branch)]);
    }

    public function status(Request $request,string $organization,string $branch,string $operation) {
        return $this->response(fn()=>['operation'=>$this->store()->operationStatus((string)$request->user()->getAuthIdentifier(),$organization,$branch,$operation)]);
    }

    public function execute(Request $request,string $organization,string $branch) {
        if(!$request->isJson()) return response()->json(['message'=>'درخواست JSON لازم است.'],415);
        $data=$request->json()->all();
        $action=$data['action']??null;$op=$data['operation_id']??null;$payload=$data['payload']??null;
        $keys=[
            'receive'=>['name','kind','quantity_mg','value_rial'],
            'roast'=>['name','lot','input_mg','output_mg','extra_rial'],
            'blend'=>['name','components','extra_rial'],
            'brew'=>['lot','quantity_mg'],
            'waste'=>['lot','quantity_mg']
        ];
        if(array_diff(array_keys($data),['action','operation_id','payload'])||!is_string($action)||!isset($keys[$action])||!is_string($op)||!is_array($payload)||array_diff(array_keys($payload),$keys[$action])){
            return response()->json(['message'=>'ساختار درخواست نامعتبر است.'],422);
        }
        if($action==='blend'&&is_array($payload['components']??null)){
            foreach($payload['components'] as $component){
                if(!is_array($component)||array_diff(array_keys($component),['lot','quantity_mg']))return response()->json(['message'=>'ساختار اجزای ترکیب نامعتبر است.'],422);
            }
        }
        return $this->response(fn()=>['result'=>$this->store()->execute((string)$request->user()->getAuthIdentifier(),$organization,$branch,$op,$action,$payload)]);
    }
}
