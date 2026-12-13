<?php
declare(strict_types=1);
require __DIR__.'/../src/ReleaseAssets.php';
use DanehNegar\Domain\ReleaseAssets as A;
$root=sys_get_temp_dir().'/dn-assets-'.bin2hex(random_bytes(8));mkdir($root,0700);
try{
    mkdir($root.'/assets');mkdir($root.'/build');mkdir($root.'/build/assets');
    file_put_contents($root.'/assets/main.css','css');file_put_contents($root.'/build/assets/app-abc.js','js');
    file_put_contents($root.'/build/manifest.json','{}');file_put_contents($root.'/assets/.env','secret');file_put_contents($root.'/assets/code.php','<?php');
    symlink($root.'/assets/main.css',$root.'/assets/link.css');
    if(A::resolve($root,'/login','GET')!==null)throw new LogicException('App route intercepted');
    if(A::resolve($root,'/assets/main.css?v=1','GET')['size']!==3||!A::resolve($root,'/build/assets/app-abc.js','HEAD')['head'])throw new LogicException('Valid asset rejected');
    foreach(['/assets','/build/manifest.json','/assets/.env','/assets/code.php','/assets/link.css','/assets//main.css','/assets/../assets/main.css','/assets/%6dain.css','/assets/%2e%2e/index.php','/assets\\main.css','/assets/missing.css'] as $uri){
        try{A::resolve($root,$uri,'GET');throw new LogicException('Unsafe path accepted: '.$uri);}
        catch(RuntimeException $e){}
    }
    try{A::resolve($root,'/assets/main.css','POST');throw new LogicException('POST accepted');}catch(RuntimeException $e){}
    $rev=str_repeat('a',40);
    if(A::versioned('/_dn_assets/'.$rev.'/assets/main.css')!==['revision'=>$rev,'uri'=>'/assets/main.css']||A::versioned('/login')!==null)throw new LogicException('Versioned route failed');
    foreach(['/_dn_assets/'.$rev.'/login','/_dn_assets/invalid/assets/main.css','/_dn_assets/'.$rev.'/build/manifest.json','/_dn_assets/'.$rev.'/assets/%6dain.css'] as $uri){
        try{A::versioned($uri);throw new LogicException('Unsafe revision path accepted');}catch(RuntimeException $e){}
    }
    echo "PASS restricted release asset resolver, revision routes and method/path safety\n";
}finally{
    $it=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::CHILD_FIRST);
    foreach($it as $e){if($e->isDir()&&!$e->isLink())rmdir($e->getPathname());else unlink($e->getPathname());}rmdir($root);
}
