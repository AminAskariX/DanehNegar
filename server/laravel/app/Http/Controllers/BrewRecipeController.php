<?php
declare(strict_types=1);
namespace App\Http\Controllers;
use App\Services\BrewRecipes;
use Illuminate\Http\Request;
use PDOException;

final class BrewRecipeController
{
    private function actor(Request $r):string{return (string)$r->user()->getAuthIdentifier();}
    private function response(callable $fn){
        try{return response()->json($fn())->header('Cache-Control','no-store');}
        catch(PDOException $e){if(in_array((int)($e->errorInfo[1]??0),[5,6],true))return response()->json(['message'=>'پایگاه داده مشغول است.'],503)->header('Retry-After','2');throw $e;}
    }
    public function index(Request $r,string $organization,string $branch,BrewRecipes $recipes){
        $p=$r->validate(['page'=>['sometimes','integer','min:1','max:100000'],'q'=>['sometimes','nullable','string','max:200']]);
        return $this->response(fn()=>$recipes->list($this->actor($r),$organization,$branch,(int)($p['page']??1),trim((string)($p['q']??''))));
    }
    public function create(Request $r,string $organization,string $branch,string $operation,BrewRecipes $recipes){
        if(!$r->isJson())return response()->json(['message'=>'درخواست JSON لازم است.'],415);
        if(strlen($r->getContent())>16000)return response()->json(['message'=>'داده بیش از حد بزرگ است.'],413);
        try{$p=json_decode($r->getContent(),true,512,JSON_THROW_ON_ERROR);}catch(\JsonException){return response()->json(['message'=>'JSON نامعتبر است.'],422);}
        if(!is_array($p)||array_is_list($p))return response()->json(['message'=>'ساختار درخواست نامعتبر است.'],422);
        if(count($p)!==2||!is_string($p['title']??null)||!is_string($p['instructions']??null)||
            trim($p['title'])===''||strlen($p['title'])>800||strlen($p['instructions'])>4000||
            preg_match('//u',$p['title'])!==1||preg_match('//u',$p['instructions'])!==1)
            return response()->json(['message'=>'نام یا دستور نامعتبر است.'],422);
        return $this->response(fn()=>$recipes->create($this->actor($r),$organization,$branch,$operation,trim($p['title']),trim($p['instructions'])));
    }
}
