<?php
declare(strict_types=1);
require __DIR__.'/../vendor/autoload.php';
$app=require __DIR__.'/../bootstrap/app.php';
$kernel=$app->make(Illuminate\Contracts\Http\Kernel::class);
foreach (['/','/up'] as $path) {
    $request=Illuminate\Http\Request::create($path,'GET');
    $response=$kernel->handle($request);
    if ($response->getStatusCode()!==200) throw new RuntimeException('Unexpected HTTP status for '.$path.': '.$response->getStatusCode());
    if ($path==='/'&&!str_contains((string)$response->getContent(),'دانه‌نگار')) throw new RuntimeException('Persian landing missing');
    $kernel->terminate($request,$response);
}
foreach([['HTTP_HOST'=>'coffee.example'],['REMOTE_ADDR'=>'192.0.2.1'],['HTTP_X_FORWARDED_FOR'=>'127.0.0.1']] as $server){
    foreach(['/','/up','/api/v1/workspaces'] as $path){
        $request=Illuminate\Http\Request::create($path,'GET',[],[],[],$server);
        $response=$kernel->handle($request);
        if($response->getStatusCode()!==403)throw new RuntimeException('Community deployment gate failed: '.$path);
        $kernel->terminate($request,$response);
    }
}
echo "PASS Laravel HTTP bootstrap, health and local edition gate\n";
$connection=$app->make('db')->connection();
$driver=$connection->getDriverName();
if (!in_array($driver,['sqlite','mysql'],true)) throw new RuntimeException('Unsupported smoke driver');
foreach(['organizations','branches','members','lots','operations','movements','users','workspace_audit','roast_profiles','brew_sessions','brew_recipes','sensory_assessments','water_profiles','coffee_origins','cafe_menu','cafe_sales','cafe_orders','ingredients','ingredient_receipts','cafe_menu_ingredients','ingredient_consumption','cafe_menu_retirements','ingredient_waste'] as $table){
    if (!$connection->getSchemaBuilder()->hasTable($table)) throw new RuntimeException('Missing table: '.$table);
}
if ((int)$connection->getPdo()->query($driver==='sqlite'?'PRAGMA foreign_keys':'SELECT @@foreign_key_checks')->fetchColumn()!==1) throw new RuntimeException('Foreign keys disabled');
echo "PASS Laravel migration schema and foreign keys\n";
