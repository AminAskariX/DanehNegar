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
echo "PASS Laravel HTTP bootstrap and health\n";
$connection=$app->make('db')->connection();
if ($connection->getDriverName()!=='sqlite') throw new RuntimeException('Smoke expects SQLite');
foreach(['organizations','branches','members','lots','operations','movements'] as $table){
    if (!$connection->getSchemaBuilder()->hasTable($table)) throw new RuntimeException('Missing table: '.$table);
}
if ((int)$connection->getPdo()->query('PRAGMA foreign_keys')->fetchColumn()!==1) throw new RuntimeException('Foreign keys disabled');
echo "PASS Laravel migration schema and foreign keys\n";
