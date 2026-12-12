<?php
declare(strict_types=1);
namespace App\Http\Controllers;
use App\Services\RoastProfiles;
use DanehNegar\Domain\RoastProfile;
use Illuminate\Http\Request;
use InvalidArgumentException;
use PDOException;

final class RoastProfileController
{
    private function actor(Request $r):string{return (string)$r->user()->getAuthIdentifier();}
    private function response(callable $fn){
        try{return response()->json($fn())->header('Cache-Control','no-store');}
        catch(InvalidArgumentException $e){return response()->json(['message'=>'داده‌های پروفایل نامعتبر است.'],422)->header('Cache-Control','no-store');}
        catch(PDOException $e){if(in_array((int)($e->errorInfo[1]??0),[5,6],true))return response()->json(['message'=>'پایگاه داده مشغول است.'],503)->header('Retry-After','2');throw $e;}
    }
    public function index(Request $r,string $organization,string $branch,RoastProfiles $profiles){
        $data=$r->validate(['page'=>['sometimes','integer','min:1','max:100000']]);
        return $this->response(fn()=>$profiles->list($this->actor($r),$organization,$branch,(int)($data['page']??1)));
    }
    public function show(Request $r,string $organization,string $branch,string $batch,RoastProfiles $profiles){
        return $this->response(fn()=>$profiles->show($this->actor($r),$organization,$branch,$batch));
    }
    public function save(Request $r,string $organization,string $branch,string $batch,RoastProfiles $profiles){
        if(!$r->isJson())return response()->json(['message'=>'درخواست JSON لازم است.'],415);
        if(strlen($r->getContent())>1500000)return response()->json(['message'=>'پروفایل بیش از حد بزرگ است.'],413);
        $data=$r->json()->all();
        if(count($data)!==2||!array_key_exists('samples',$data)||!array_key_exists('milestones',$data))return response()->json(['message'=>'ساختار پروفایل نامعتبر است.'],422);
        return $this->response(fn()=>$profiles->save($this->actor($r),$organization,$branch,$batch,RoastProfile::normalize($data['samples'],$data['milestones'])));
    }
}
