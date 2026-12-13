<?php
declare(strict_types=1);
namespace App\Http\Controllers;
use App\Services\CafeManager;
use DanehNegar\Domain\InventoryMath;
use DanehNegar\Domain\IngredientUnits;
use DanehNegar\Domain\SqliteInventory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use PDOException;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpException;
final class CafeController {
    private function actor(Request $r):string{return (string)$r->user()->getAuthIdentifier();}
    private function response(callable $fn){
        try{return response()->json($fn())->header('Cache-Control','no-store');}
        catch(HttpException $e){throw $e;}
        catch(InvalidArgumentException $e){return response()->json(['message'=>'مقدار یا هزینه نامعتبر است.'],422);}
        catch(PDOException $e){if(in_array((int)($e->errorInfo[1]??0),[5,6],true))return response()->json(['message'=>'پایگاه داده مشغول است.'],503)->header('Retry-After','2');throw $e;}
        catch(RuntimeException $e){$code=match($e->getMessage()){'Forbidden'=>403,'Menu not found','Lot not found in workspace'=>404,'Operation id conflict','Insufficient or incompatible stock','Insufficient ingredient stock','Ingredient menu requires order','Menu retired'=>409,default=>500};if($code===500)throw $e;return response()->json(['message'=>match($code){403=>'دسترسی مجاز نیست.',404=>'منو یا محموله یافت نشد.',default=>'تعارض شناسه یا موجودی ناکافی است.'}],$code);}
    }
    private function body(Request $r):array{
        if(!$r->isJson())throw new HttpException(415,'JSON لازم است.');
        if(strlen($r->getContent())>16000)throw new HttpException(413);
        try{$p=json_decode($r->getContent(),true,512,JSON_THROW_ON_ERROR);}catch(\JsonException){throw new HttpException(422,'JSON نامعتبر است.');}
        if(!is_array($p)||array_is_list($p))throw new HttpException(422);
        return $p;
    }
    private function id(mixed $id):string{if(!is_string($id)||!preg_match('/\A[A-Za-z0-9_-]{1,128}\z/',$id))throw new InvalidArgumentException('Invalid ID');return $id;}
    public function index(Request $r,string $organization,string $branch,CafeManager $service){
        $p=$r->validate(['page'=>['sometimes','integer','min:1','max:100000'],'archived'=>['sometimes','boolean']]);
        return $this->response(fn()=>$service->index($this->actor($r),$organization,$branch,(int)($p['page']??1),(bool)($p['archived']??false)));
    }
    public function menu(Request $r,string $organization,string $branch,CafeManager $service){
        return $this->response(function()use($r,$organization,$branch,$service){
            $p=$this->body($r);$previous=array_key_exists('previous_menu_id',$p)?$this->id($p['previous_menu_id']):null;unset($p['previous_menu_id']);$recipe=IngredientUnits::recipe(array_key_exists('ingredients',$p)?$p['ingredients']:[]);unset($p['ingredients']);$keys=['menu_id','name','lot_id','dose_mg','price_rial','extra_rial'];
            if(count($p)!==count($keys)||array_diff($keys,array_keys($p))||!is_string($p['name'])||trim($p['name'])===''||strlen($p['name'])>800||preg_match('//u',$p['name'])!==1||!is_int($p['dose_mg'])||$p['dose_mg']<1||$p['dose_mg']>1000000||!is_int($p['price_rial'])||!is_int($p['extra_rial']))throw new InvalidArgumentException('Invalid menu');
            return $service->create($this->actor($r),$organization,$branch,$this->id($p['menu_id']),['name'=>trim($p['name']),'lot_id'=>$this->id($p['lot_id']),'dose_mg'=>$p['dose_mg'],'price_rial'=>InventoryMath::checked($p['price_rial']),'extra_rial'=>InventoryMath::checked($p['extra_rial'])],$recipe,$previous);
        });
    }
    public function report(Request $r,string $organization,string $branch,CafeManager $service){
        $p=$r->validate(['from'=>['required','date_format:Y-m-d'],'to'=>['required','date_format:Y-m-d','after_or_equal:from']]);
        return $this->response(fn()=>$service->report($this->actor($r),$organization,$branch,$p['from'],$p['to']));
    }
    public function archive(Request $r,string $organization,string $branch,CafeManager $service){
        return $this->response(function()use($r,$organization,$branch,$service){
            $p=$this->body($r);if(count($p)!==1)throw new InvalidArgumentException('Invalid archive');
            return $service->archive($this->actor($r),$organization,$branch,$this->id($p['menu_id']??null));
        });
    }
    public function ingredients(Request $r,string $organization,string $branch,CafeManager $service){
        return $this->response(fn()=>$service->ingredients($this->actor($r),$organization,$branch));
    }
    public function ingredient(Request $r,string $organization,string $branch,CafeManager $service){
        return $this->response(function()use($r,$organization,$branch,$service){
            $p=$this->body($r);
            if(count($p)!==3||!is_string($p['name']??null)||trim($p['name'])===''||strlen($p['name'])>800||preg_match('//u',$p['name'])!==1||!in_array($p['unit']??null,['g','ml','piece'],true))throw new InvalidArgumentException('Invalid ingredient');
            return $service->ingredient($this->actor($r),$organization,$branch,$this->id($p['ingredient_id']??null),trim($p['name']),$p['unit']);
        });
    }
    public function receipt(Request $r,string $organization,string $branch,CafeManager $service){
        return $this->response(function()use($r,$organization,$branch,$service){
            $p=$this->body($r);if(count($p)!==4||!is_int($p['value_rial']??null))throw new InvalidArgumentException('Invalid receipt');
            return $service->receiveIngredient($this->actor($r),$organization,$branch,$this->id($p['receipt_id']??null),$this->id($p['ingredient_id']??null),IngredientUnits::quantity($p['quantity']??null),InventoryMath::checked($p['value_rial']));
        });
    }
    public function waste(Request $r,string $organization,string $branch,CafeManager $service){
        return $this->response(function()use($r,$organization,$branch,$service){
            $p=$this->body($r);
            if(count($p)!==5||!in_array($p['reason']??null,['expired','spill','damage','preparation','other'],true)||!is_string($p['notes']??null)||strlen($p['notes'])>2000||preg_match('//u',$p['notes'])!==1||($p['reason']==='other'&&trim($p['notes'])===''))throw new InvalidArgumentException('Invalid waste');
            return $service->wasteIngredient($this->actor($r),$organization,$branch,$this->id($p['waste_id']??null),$this->id($p['ingredient_id']??null),IngredientUnits::quantity($p['quantity']??null),$p['reason'],trim($p['notes']));
        });
    }
    public function valuation(Request $r,string $organization,string $branch,CafeManager $service){
        return $this->response(fn()=>$service->valuation($this->actor($r),$organization,$branch));
    }
    public function order(Request $r,string $organization,string $branch){
        return $this->response(function()use($r,$organization,$branch){
            $p=$this->body($r);if(count($p)!==2||!is_array($p['items']??null))throw new InvalidArgumentException('Invalid cart');
            return ['order'=>(new SqliteInventory(DB::connection()->getPdo()))->cafeOrder($this->actor($r),$organization,$branch,$this->id($p['order_id']??null),$p['items'])];
        });
    }
    public function sale(Request $r,string $organization,string $branch){
        return $this->response(function()use($r,$organization,$branch){
            $p=$this->body($r);if(count($p)!==3||!is_int($p['cups']??null))throw new InvalidArgumentException('Invalid sale');
            return ['sale'=>(new SqliteInventory(DB::connection()->getPdo()))->cafeSale($this->actor($r),$organization,$branch,$this->id($p['sale_id']??null),$this->id($p['menu_id']??null),$p['cups'])];
        });
    }
}
