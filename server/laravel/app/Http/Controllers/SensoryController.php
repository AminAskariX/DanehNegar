<?php
declare(strict_types=1);
namespace App\Http\Controllers;
use App\Services\SensoryAssessments;
use Illuminate\Http\Request;
use InvalidArgumentException;
use PDOException;
final class SensoryController {
    private function actor(Request $r):string{return (string)$r->user()->getAuthIdentifier();}
    private function response(callable $fn){
        try{return response()->json($fn())->header('Cache-Control','no-store');}
        catch(InvalidArgumentException $e){return response()->json(['message'=>'اطلاعات ارزیابی نامعتبر است.'],422)->header('Cache-Control','no-store');}
        catch(PDOException $e){if(in_array((int)($e->errorInfo[1]??0),[5,6],true))return response()->json(['message'=>'پایگاه داده مشغول است.'],503)->header('Retry-After','2');throw $e;}
    }
    public function index(Request $r,string $organization,string $branch,SensoryAssessments $service){
        $p=$r->validate(['page'=>['sometimes','integer','min:1','max:100000'],'batch_id'=>['sometimes','nullable','string','regex:/\A[A-Za-z0-9_-]{1,128}\z/']]);
        return $this->response(fn()=>$service->list($this->actor($r),$organization,$branch,(int)($p['page']??1),$p['batch_id']??null));
    }
    public function create(Request $r,string $organization,string $branch,string $batch,SensoryAssessments $service){
        if(!$r->isJson())return response()->json(['message'=>'درخواست JSON لازم است.'],415);
        if(strlen($r->getContent())>16000)return response()->json(['message'=>'داده بیش از حد بزرگ است.'],413);
        try{$p=json_decode($r->getContent(),true,512,JSON_THROW_ON_ERROR);}catch(\JsonException){return response()->json(['message'=>'JSON نامعتبر است.'],422);}
        if(!is_array($p)||array_is_list($p))return response()->json(['message'=>'ساختار درخواست نامعتبر است.'],422);
        if(count($p)!==2||!is_string($p['assessment_id']??null)||!preg_match('/\A[A-Za-z0-9_-]{1,128}\z/',$p['assessment_id'])||!is_array($p['assessment']??null))
            return response()->json(['message'=>'ساختار ارزیابی نامعتبر است.'],422);
        return $this->response(fn()=>$service->create($this->actor($r),$organization,$branch,$batch,$p['assessment_id'],$p['assessment']));
    }
}
