<?php
declare(strict_types=1);
if(getenv('DN_HTTP_TEST')!=='1')throw new RuntimeException('Test fixture only');
require __DIR__.'/../vendor/autoload.php';
$app=require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
foreach(['owner','other','viewer','sensory','sensory_view','water','passport','cafe','cafe_ingredients','stock_audit','stock_view','device_test'] as $id){
    User::create(['id'=>$id,'name'=>$id,'email'=>$id.'@example.test','password'=>Hash::make('only-for-ci-password')]);
}
DB::table('organizations')->insert([['id'=>'a'],['id'=>'b']]);
DB::table('branches')->insert([['organization_id'=>'a','id'=>'main'],['organization_id'=>'a','id'=>'west'],['organization_id'=>'b','id'=>'main']]);
DB::table('members')->insert([
    ['organization_id'=>'a','user_id'=>'owner','branch_id'=>null,'role'=>'owner','active'=>1],
    ['organization_id'=>'b','user_id'=>'other','branch_id'=>null,'role'=>'owner','active'=>1],
    ['organization_id'=>'a','user_id'=>'viewer','branch_id'=>'main','role'=>'viewer','active'=>1],
    ['organization_id'=>'a','user_id'=>'sensory','branch_id'=>'main','role'=>'barista','active'=>1],
    ['organization_id'=>'a','user_id'=>'sensory_view','branch_id'=>'main','role'=>'viewer','active'=>1],
    ['organization_id'=>'b','user_id'=>'water','branch_id'=>'main','role'=>'barista','active'=>1],
    ['organization_id'=>'a','user_id'=>'passport','branch_id'=>'main','role'=>'manager','active'=>1],
    ['organization_id'=>'b','user_id'=>'cafe','branch_id'=>'main','role'=>'manager','active'=>1],
    ['organization_id'=>'b','user_id'=>'cafe_ingredients','branch_id'=>'main','role'=>'manager','active'=>1],
    ['organization_id'=>'b','user_id'=>'stock_audit','branch_id'=>'main','role'=>'manager','active'=>1],
    ['organization_id'=>'b','user_id'=>'stock_view','branch_id'=>'main','role'=>'viewer','active'=>1],
    ['organization_id'=>'b','user_id'=>'device_test','branch_id'=>'main','role'=>'barista','active'=>1]
]);
