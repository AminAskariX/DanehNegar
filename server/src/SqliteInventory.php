<?php
declare(strict_types=1);
namespace DanehNegar\Domain;

use PDO;
use RuntimeException;
use InvalidArgumentException;
use Throwable;

/**
 * SQLite reference adapter, not an HTTP API. The caller supplies the identity
 * of an authenticated user, never a user id copied from an untrusted request.
 * All quantities are integer milligrams; all costs integer rials.
 */
final class SqliteInventory
{
    public function __construct(private PDO $db)
    {
        if ($db->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'sqlite') {
            throw new InvalidArgumentException('SQLite connection required');
        }
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $db->exec('PRAGMA foreign_keys=ON');
        if ((int)$db->query('PRAGMA foreign_keys')->fetchColumn() !== 1) {
            throw new RuntimeException('Foreign keys required');
        }
        $db->exec('PRAGMA busy_timeout=5000');
    }

    private function query(string $sql, array $params = []): \PDOStatement
    {
        $stmt=$this->db->prepare($sql);
        foreach (array_values($params) as $i=>$v) {
            $stmt->bindValue($i+1,$v,is_int($v)?PDO::PARAM_INT:($v===null?PDO::PARAM_NULL:PDO::PARAM_STR));
        }
        $stmt->execute();
        return $stmt;
    }

    private static function id(string $id): string
    {
        if (!preg_match('/\A[A-Za-z0-9_-]{1,128}\z/D',$id)) {
            throw new InvalidArgumentException('Invalid identifier');
        }
        return $id;
    }

    private static function quantity(mixed $v): int
    {
        if (!is_int($v) || $v<=0) throw new InvalidArgumentException('Invalid quantity');
        return InventoryMath::checked($v);
    }

    private static function money(mixed $v): int
    {
        if (!is_int($v)) throw new InvalidArgumentException('Invalid money');
        return InventoryMath::checked($v);
    }

    private static function name(mixed $v): string
    {
        if (!is_string($v) || trim($v)==='' || strlen($v)>800 || preg_match('//u',$v)!==1) {
            throw new InvalidArgumentException('Invalid name');
        }
        return trim($v);
    }

    private function authorize(string $user,string $org,string $branch,string $action): void
    {
        $m=$this->query('SELECT organization_id,branch_id,role,active FROM members WHERE organization_id=? AND user_id=?',[$org,$user])->fetch(PDO::FETCH_ASSOC);
        $exists=$this->query('SELECT 1 FROM branches WHERE organization_id=? AND id=?',[$org,$branch])->fetchColumn();
        if (!$m || !$exists || !WorkspaceAccess::allows([
            'organization'=>$m['organization_id'],'branch'=>$m['branch_id'],
            'role'=>$m['role'],'active'=>(int)$m['active']===1
        ],$org,$branch,$action)) throw new RuntimeException('Forbidden');
    }

    private function lot(string $org,string $branch,string $id): array
    {
        $row=$this->query('SELECT * FROM lots WHERE organization_id=? AND branch_id=? AND id=?',[$org,$branch,$id])->fetch(PDO::FETCH_ASSOC);
        if (!$row) throw new RuntimeException('Lot not found in workspace');
        return $row;
    }

    /** Read only the caller's committed operation; a missing record is not proof an in-flight write failed. */
    public function operationStatus(string $user,string $org,string $branch,string $op):array
    {
        foreach([$user,$org,$branch,$op] as $v)self::id($v);
        $this->db->exec('BEGIN');
        try {
            $this->authorize($user,$org,$branch,'read');
            $row=$this->query('SELECT action,recorded_at,result_json FROM operations WHERE organization_id=? AND branch_id=? AND id=? AND actor_id=?',[$org,$branch,$op,$user])->fetch(PDO::FETCH_ASSOC);
            if(!$row)throw new RuntimeException('Operation not found');
            $result=['id'=>$op,'action'=>$row['action'],'recorded_at'=>$row['recorded_at'],'result'=>json_decode($row['result_json'],true,512,JSON_THROW_ON_ERROR)];
            $this->db->exec('COMMIT');
            return $result;
        }catch(Throwable $e){$this->db->exec('ROLLBACK');throw $e;}
    }

    public function listLots(string $user,string $org,string $branch): array
    {
        foreach ([$user,$org,$branch] as $v) self::id($v);
        // Membership and data must be evaluated against the same snapshot.
        $this->db->exec('BEGIN');
        try {
            $this->authorize($user,$org,$branch,'read');
            $rows=$this->query('SELECT id,name,kind,quantity_mg,value_rial FROM lots WHERE organization_id=? AND branch_id=? ORDER BY id',[$org,$branch])->fetchAll(PDO::FETCH_ASSOC);
            $this->db->exec('COMMIT');
            return $rows;
        } catch (Throwable $e) {
            $this->db->exec('ROLLBACK');
            throw $e;
        }
    }

    /**
     * Receive: name,kind,quantity_mg,value_rial.
     * Roast: name,lot,input_mg,output_mg,extra_rial.
     * Blend: name,components [{lot,quantity_mg}],extra_rial.
     * Brew/waste: lot,quantity_mg. Detailed recipe and waste reason are future modules.
     */
    public function execute(string $user,string $org,string $branch,string $op,string $action,array $payload): array
    {
        foreach ([$user,$org,$branch,$op] as $v) self::id($v);
        if (!in_array($action,['receive','roast','blend','brew','waste'],true)) throw new InvalidArgumentException('Unknown operation');
        $p=$this->normalize($action,$payload);
        $hash=hash('sha256',json_encode([$action,$p],JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE));
        // Reserve the writer lock before checking membership, replay, and stock.
        $this->db->exec('BEGIN IMMEDIATE');
        try {
            $this->authorize($user,$org,$branch,$action);
            $previous=$this->query('SELECT actor_id,request_hash,result_json FROM operations WHERE organization_id=? AND branch_id=? AND id=?',[$org,$branch,$op])->fetch(PDO::FETCH_ASSOC);
            if ($previous) {
                if ($previous['actor_id']!==$user || !hash_equals($previous['request_hash'],$hash)) throw new RuntimeException('Operation id conflict');
                $result=json_decode($previous['result_json'],true,512,JSON_THROW_ON_ERROR);
                $this->db->exec('COMMIT');
                return $result;
            }
            $this->query('INSERT INTO operations VALUES (?,?,?,?,?,?,?,?)',[$org,$branch,$op,$user,$action,$hash,gmdate('Y-m-d\TH:i:s\Z'),'{}']);
            $result=match($action){
                'receive'=>$this->produce($org,$branch,$op,$p['name'],$p['kind'],$p['quantity_mg'],$p['value_rial']),
                'roast'=>$this->roast($org,$branch,$op,$p),
                'blend'=>$this->blend($org,$branch,$op,$p),
                'brew','waste'=>['lot'=>$p['lot'],'quantity_mg'=>$p['quantity_mg'],'value_rial'=>$this->consume($org,$branch,$op,$p['lot'],$p['quantity_mg'],$action==='brew'?'roasted':null)]
            };
            $this->query('UPDATE operations SET result_json=? WHERE organization_id=? AND branch_id=? AND id=?',[json_encode($result,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE),$org,$branch,$op]);
            $this->db->exec('COMMIT');
            return $result;
        } catch (Throwable $e) {
            $this->db->exec('ROLLBACK');
            throw $e;
        }
    }

    /** Single-menu sale; stock, journal and receipt commit together. Cafe tables are Laravel migrations. */
    public function cafeSale(string $user,string $org,string $branch,string $id,string $menuId,int $cups):array
    {
        foreach([$user,$org,$branch,$id,$menuId] as $v)self::id($v);
        CafeMath::multiply(1,$cups);
        $this->db->exec('BEGIN IMMEDIATE');
        try{
            $this->authorize($user,$org,$branch,'brew');
            $old=$this->query('SELECT actor_id,menu_id,cups,result_json FROM cafe_sales WHERE organization_id=? AND branch_id=? AND id=?',[$org,$branch,$id])->fetch(PDO::FETCH_ASSOC);
            if($old){
                if($old['actor_id']!==$user||$old['menu_id']!==$menuId||(int)$old['cups']!==$cups)throw new RuntimeException('Operation id conflict');
                $r=json_decode($old['result_json'],true,512,JSON_THROW_ON_ERROR);
                $this->db->exec('COMMIT');return $r;
            }
            if($this->query('SELECT 1 FROM operations WHERE organization_id=? AND branch_id=? AND id=?',[$org,$branch,$id])->fetchColumn())throw new RuntimeException('Operation id conflict');
            $menu=$this->query('SELECT * FROM cafe_menu WHERE organization_id=? AND branch_id=? AND id=?',[$org,$branch,$menuId])->fetch(PDO::FETCH_ASSOC);
            if(!$menu)throw new RuntimeException('Menu not found');
            if($this->query('SELECT 1 FROM cafe_menu_retirements WHERE organization_id=? AND branch_id=? AND menu_id=?',[$org,$branch,$menuId])->fetchColumn())throw new RuntimeException('Menu retired');
            if($this->query('SELECT 1 FROM cafe_menu_ingredients WHERE organization_id=? AND branch_id=? AND menu_id=?',[$org,$branch,$menuId])->fetchColumn())throw new RuntimeException('Ingredient menu requires order');
            $qty=CafeMath::multiply((int)$menu['dose_mg'],$cups);
            $at=gmdate('Y-m-d\TH:i:s\Z');
            $hash=hash('sha256',json_encode(['cafe_sale',$menuId,$cups],JSON_THROW_ON_ERROR));
            $this->query('INSERT INTO operations VALUES (?,?,?,?,?,?,?,?)',[$org,$branch,$id,$user,'brew',$hash,$at,'{}']);
            $coffee=$this->consume($org,$branch,$id,$menu['lot_id'],$qty,'roasted');
            $r=['id'=>$id,'menu_id'=>$menuId,'name'=>$menu['name'],'lot'=>$menu['lot_id'],'cups'=>$cups,'quantity_mg'=>$qty,'recorded_at'=>$at]+CafeMath::totals((int)$menu['price_rial'],(int)$menu['extra_rial'],$coffee,$cups);
            $json=json_encode($r,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
            $this->query('UPDATE operations SET result_json=? WHERE organization_id=? AND branch_id=? AND id=?',[$json,$org,$branch,$id]);
            $this->query('INSERT INTO cafe_sales VALUES (?,?,?,?,?,?,?,?)',[$org,$branch,$id,$menuId,$user,$cups,$json,$at]);
            $this->db->exec('COMMIT');return $r;
        }catch(Throwable $e){$this->db->exec('ROLLBACK');throw $e;}
    }

    /** One order, one movement per distinct coffee lot. Legacy single-item receipts remain unchanged. */
    public function cafeOrder(string $user,string $org,string $branch,string $id,array $items):array
    {
        foreach([$user,$org,$branch,$id] as $v)self::id($v);
        if(!array_is_list($items)||count($items)<1||count($items)>30)throw new InvalidArgumentException('Invalid cart');
        $seen=[];$cups=0;
        foreach($items as $item){
            if(!is_array($item)||count($item)!==2||!is_string($item['menu_id']??null)||!is_int($item['cups']??null))throw new InvalidArgumentException('Invalid item');
            $m=self::id($item['menu_id']);CafeMath::multiply(1,$item['cups']);
            if(isset($seen[$m]))throw new InvalidArgumentException('Duplicate item');
            $seen[$m]=true;$cups+=$item['cups'];
            if($cups>1000)throw new InvalidArgumentException('Too many cups');
        }
        $items=array_map(fn($i)=>['menu_id'=>$i['menu_id'],'cups'=>$i['cups']],$items);
        usort($items,fn($a,$b)=>strcmp($a['menu_id'],$b['menu_id']));
        $hash=hash('sha256',json_encode(['cafe_order',$items],JSON_THROW_ON_ERROR));
        $this->db->exec('BEGIN IMMEDIATE');
        try {
            $this->authorize($user,$org,$branch,'brew');
            $old=$this->query('SELECT actor_id,request_hash,result_json FROM cafe_orders WHERE organization_id=? AND branch_id=? AND id=?',[$org,$branch,$id])->fetch(PDO::FETCH_ASSOC);
            if($old){
                if($old['actor_id']!==$user||!hash_equals($old['request_hash'],$hash))throw new RuntimeException('Operation id conflict');
                $r=json_decode($old['result_json'],true,512,JSON_THROW_ON_ERROR);$this->db->exec('COMMIT');return $r;
            }
            if($this->query('SELECT 1 FROM operations WHERE organization_id=? AND branch_id=? AND id=?',[$org,$branch,$id])->fetchColumn())throw new RuntimeException('Operation id conflict');
            $lines=[];$groups=[];$ingredientGroups=[];$revenue=0;$other=0;$quantity=0;
            foreach($items as $item){
                $m=$this->query('SELECT * FROM cafe_menu WHERE organization_id=? AND branch_id=? AND id=?',[$org,$branch,$item['menu_id']])->fetch(PDO::FETCH_ASSOC);
                if(!$m)throw new RuntimeException('Menu not found');
                if($this->query('SELECT 1 FROM cafe_menu_retirements WHERE organization_id=? AND branch_id=? AND menu_id=?',[$org,$branch,$item['menu_id']])->fetchColumn())throw new RuntimeException('Menu retired');
                $q=CafeMath::multiply((int)$m['dose_mg'],$item['cups']);
                $r=CafeMath::multiply((int)$m['price_rial'],$item['cups']);$e=CafeMath::multiply((int)$m['extra_rial'],$item['cups']);
                $revenue=InventoryMath::add($revenue,$r);$other=InventoryMath::add($other,$e);$quantity=InventoryMath::add($quantity,$q);
                $key=$m['lot_id'];$groups[$key]=InventoryMath::add($groups[$key]??0,$q);
                $recipe=$this->query('SELECT r.ingredient_id,r.quantity,i.name,i.unit FROM cafe_menu_ingredients r JOIN ingredients i ON i.organization_id=r.organization_id AND i.branch_id=r.branch_id AND i.id=r.ingredient_id WHERE r.organization_id=? AND r.branch_id=? AND r.menu_id=? ORDER BY r.ingredient_id',[$org,$branch,$m['id']])->fetchAll(PDO::FETCH_ASSOC);
                $lineIngredients=[];
                foreach($recipe as $ingredient){
                    $k=$ingredient['ingredient_id'];$amount=CafeMath::multiply((int)$ingredient['quantity'],$item['cups']);
                    $ingredientGroups[$k]=InventoryMath::add($ingredientGroups[$k]??0,$amount);
                    $lineIngredients[]=['ingredient_id'=>$k,'name'=>$ingredient['name'],'unit'=>$ingredient['unit'],'quantity'=>$amount];
                }
                $lines[]=['ingredients'=>$lineIngredients,'menu_id'=>$m['id'],'name'=>$m['name'],'lot'=>$m['lot_id'],'cups'=>$item['cups'],'dose_mg'=>(int)$m['dose_mg'],'price_rial'=>(int)$m['price_rial'],'quantity_mg'=>$q,'revenue_rial'=>$r,'estimated_other_rial'=>$e];
            }
            $at=gmdate('Y-m-d\TH:i:s\Z');
            $this->query('INSERT INTO operations VALUES (?,?,?,?,?,?,?,?)',[$org,$branch,$id,$user,'brew',$hash,$at,'{}']);
            $costs=[];$coffee=0;$allocated=[];$used=[];
            ksort($groups,SORT_STRING);
            foreach($groups as $lot=>$q){
                $costs[$lot]=$this->consume($org,$branch,$id,(string)$lot,$q,'roasted');
                $coffee=InventoryMath::add($coffee,$costs[$lot]);
            }
            $ingredientCosts=[];$ingredientTotal=0;$ingredientUsed=[];$ingredientAllocated=[];
            ksort($ingredientGroups,SORT_STRING);
            foreach($ingredientGroups as $k=>$q){
                $row=$this->query('SELECT quantity,value_rial FROM ingredients WHERE organization_id=? AND branch_id=? AND id=?',[$org,$branch,(string)$k])->fetch(PDO::FETCH_ASSOC);
                if(!$row||$q>(int)$row['quantity'])throw new RuntimeException('Insufficient ingredient stock');
                $cost=InventoryMath::allocate((int)$row['value_rial'],$q,(int)$row['quantity']);
                $this->query('UPDATE ingredients SET quantity=?,value_rial=? WHERE organization_id=? AND branch_id=? AND id=?',[(int)$row['quantity']-$q,(int)$row['value_rial']-$cost,$org,$branch,(string)$k]);
                $ingredientCosts[$k]=$cost;$ingredientTotal=InventoryMath::add($ingredientTotal,$cost);
            }
            // Cumulative proportional allocation makes line costs sum exactly to the lot movement.
            foreach($lines as &$line){
                $k=$line['lot'];$used[$k]=($used[$k]??0)+$line['quantity_mg'];
                $next=InventoryMath::allocate($costs[$k],$used[$k],$groups[$k]);
                $line['coffee_cost_rial']=$next-($allocated[$k]??0);$allocated[$k]=$next;
                $line['ingredient_cost_rial']=0;
                foreach($line['ingredients'] as &$ingredient){
                    $k=$ingredient['ingredient_id'];$ingredientUsed[$k]=($ingredientUsed[$k]??0)+$ingredient['quantity'];
                    $next=InventoryMath::allocate($ingredientCosts[$k],$ingredientUsed[$k],$ingredientGroups[$k]);
                    $ingredient['cost_rial']=$next-($ingredientAllocated[$k]??0);$ingredientAllocated[$k]=$next;
                    $line['ingredient_cost_rial']=InventoryMath::add($line['ingredient_cost_rial'],$ingredient['cost_rial']);
                }
                unset($ingredient);
                $line['estimated_total_cost_rial']=InventoryMath::add(InventoryMath::add($line['coffee_cost_rial'],$line['ingredient_cost_rial']),$line['estimated_other_rial']);
                $line['estimated_contribution_rial']=$line['revenue_rial']-$line['estimated_total_cost_rial'];
            }
            unset($line);
            $total=InventoryMath::add(InventoryMath::add($coffee,$ingredientTotal),$other);
            $r=['id'=>$id,'cups'=>$cups,'quantity_mg'=>$quantity,'recorded_at'=>$at,'lines'=>$lines,'ingredient_cost_rial'=>$ingredientTotal,'revenue_rial'=>$revenue,'coffee_cost_rial'=>$coffee,'estimated_other_rial'=>$other,'estimated_total_cost_rial'=>$total,'estimated_contribution_rial'=>$revenue-$total];
            $json=json_encode($r,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
            $this->query('UPDATE operations SET result_json=? WHERE organization_id=? AND branch_id=? AND id=?',[$json,$org,$branch,$id]);
            $this->query('INSERT INTO cafe_orders VALUES (?,?,?,?,?,?,?)',[$org,$branch,$id,$user,$hash,$json,$at]);
            foreach($ingredientGroups as $k=>$q)$this->query('INSERT INTO ingredient_consumption VALUES (?,?,?,?,?,?)',[$org,$branch,$id,(string)$k,$q,$ingredientCosts[$k]]);
            $this->db->exec('COMMIT');return $r;
        }catch(Throwable $e){$this->db->exec('ROLLBACK');throw $e;}
    }

    private function normalize(string $action,array $p): array
    {
        $lot=static fn(mixed $v): string=>is_string($v)?self::id($v):throw new InvalidArgumentException('Invalid lot');
        if ($action==='receive') {
            $kind=$p['kind']??null;
            if (!in_array($kind,['green','roasted'],true)) throw new InvalidArgumentException('Invalid kind');
            return ['name'=>self::name($p['name']??null),'kind'=>$kind,'quantity_mg'=>self::quantity($p['quantity_mg']??null),'value_rial'=>self::money($p['value_rial']??null)];
        }
        if ($action==='roast') {
            $input=self::quantity($p['input_mg']??null);$output=self::quantity($p['output_mg']??null);
            if($output>$input) throw new InvalidArgumentException('Output exceeds input');
            return ['name'=>self::name($p['name']??null),'lot'=>$lot($p['lot']??null),'input_mg'=>$input,'output_mg'=>$output,'extra_rial'=>self::money($p['extra_rial']??null)];
        }
        if ($action==='blend') {
            $components=$p['components']??null;
            if(!is_array($components)||!array_is_list($components)||count($components)<2||count($components)>30) throw new InvalidArgumentException('Invalid component count');
            $normalized=[];$seen=[];
            foreach($components as $c){
                if(!is_array($c))throw new InvalidArgumentException('Invalid component');
                $id=$lot($c['lot']??null);
                if(isset($seen[$id]))throw new InvalidArgumentException('Duplicate component');
                $seen[$id]=true;$normalized[]=['lot'=>$id,'quantity_mg'=>self::quantity($c['quantity_mg']??null)];
            }
            usort($normalized,static fn($a,$b)=>strcmp($a['lot'],$b['lot']));
            return ['name'=>self::name($p['name']??null),'components'=>$normalized,'extra_rial'=>self::money($p['extra_rial']??null)];
        }
        return ['lot'=>$lot($p['lot']??null),'quantity_mg'=>self::quantity($p['quantity_mg']??null)];
    }

    private function move(string $org,string $branch,string $op,string $lot,string $direction,int $qty,int $cost): void
    {
        $this->query('INSERT INTO movements VALUES (?,?,?,?,?,?,?)',[$org,$branch,$op,$lot,$direction,$qty,$cost]);
    }

    private function consume(string $org,string $branch,string $op,string $id,int $qty,?string $kind): int
    {
        $l=$this->lot($org,$branch,$id);
        if(($kind!==null&&$l['kind']!==$kind)||$qty>(int)$l['quantity_mg'])throw new RuntimeException('Insufficient or incompatible stock');
        $cost=InventoryMath::allocate((int)$l['value_rial'],$qty,(int)$l['quantity_mg']);
        $this->query('UPDATE lots SET quantity_mg=?,value_rial=? WHERE organization_id=? AND branch_id=? AND id=?',[(int)$l['quantity_mg']-$qty,(int)$l['value_rial']-$cost,$org,$branch,$id]);
        $this->move($org,$branch,$op,$id,'out',$qty,$cost);
        return $cost;
    }

    private function produce(string $org,string $branch,string $op,string $name,string $kind,int $qty,int $cost): array
    {
        $this->query('INSERT INTO lots VALUES (?,?,?,?,?,?,?)',[$org,$branch,$op,$name,$kind,$qty,$cost]);
        $this->move($org,$branch,$op,$op,'in',$qty,$cost);
        return ['lot'=>$op,'quantity_mg'=>$qty,'value_rial'=>$cost];
    }

    private function roast(string $org,string $branch,string $op,array $p): array
    {
        $cost=InventoryMath::add($this->consume($org,$branch,$op,$p['lot'],$p['input_mg'],'green'),$p['extra_rial']);
        return $this->produce($org,$branch,$op,$p['name'],'roasted',$p['output_mg'],$cost);
    }

    private function blend(string $org,string $branch,string $op,array $p): array
    {
        $qty=0;$cost=$p['extra_rial'];
        foreach($p['components'] as $c){
            $qty=InventoryMath::add($qty,$c['quantity_mg']);
            $cost=InventoryMath::add($cost,$this->consume($org,$branch,$op,$c['lot'],$c['quantity_mg'],'roasted'));
        }
        return $this->produce($org,$branch,$op,$p['name'],'roasted',$qty,$cost);
    }
}
