<?php
declare(strict_types=1);

// This file lives outside the document root; only the tiny public loader calls it.
ini_set('display_errors','0');
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
header('X-Frame-Options: DENY');
header('Content-Type: text/html; charset=UTF-8');
$base=__DIR__;
function fail(int $code,string $message):never{http_response_code($code);echo htmlspecialchars($message,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');exit;}
function existsState(string $base):bool{return file_exists($base.'/.env')||file_exists($base.'/install.pending')||file_exists($base.'/install.complete');}
if(existsState($base))fail(404,'نصب‌کننده در دسترس نیست.');
$public=realpath(dirname($base,3).'/public_html');
if(!$public||realpath((string)($_SERVER['DOCUMENT_ROOT']??''))!==$public||!is_file($public.'/build/manifest.json'))fail(503,'ساختار پوشه‌های بسته صحیح نیست.');
$https=isset($_SERVER['HTTPS'])&&in_array(strtolower((string)$_SERVER['HTTPS']),['on','1'],true);
$ci=PHP_SAPI==='cli-server'&&getenv('DN_INSTALLER_CI')==='1'&&in_array($_SERVER['REMOTE_ADDR']??'',['127.0.0.1','::1'],true);
if(!$https&&!$ci)fail(403,'برای نصب اتصال HTTPS لازم است.');
$tokenPath=$base.'/install.token';
function token(string $path):string{
    if(!is_file($path)||is_link($path)||!is_readable($path)||filesize($path)>128||((fileperms($path)&0077)!==0))return '';
    $v=trim((string)file_get_contents($path));
    return preg_match('/\A[a-fA-F0-9]{64}\z/',$v)?$v:'';
}
if(token($tokenPath)==='')fail(404,'نصب‌کننده فعال نیست.');
$checks=['PHP 8.4 یا جدیدتر'=>PHP_VERSION_ID>=80400,'PDO MySQL'=>extension_loaded('pdo_mysql'),'OpenSSL'=>extension_loaded('openssl'),'mbstring'=>extension_loaded('mbstring'),'XML و DOM'=>extension_loaded('xml')&&extension_loaded('dom'),'cURL'=>extension_loaded('curl'),'پوشه خصوصی قابل نوشتن'=>is_writable($base),'پوشه storage'=>is_writable($base.'/storage')&&is_writable($base.'/storage/framework/sessions')&&is_writable($base.'/storage/framework/views')&&is_writable($base.'/storage/logs'),'پوشه cache'=>is_writable($base.'/bootstrap/cache')&&is_writable($base.'/storage/framework/cache/data'),'وابستگی‌های برنامه'=>is_file($base.'/vendor/autoload.php')];
$ready=!in_array(false,$checks,true);
$method=$_SERVER['REQUEST_METHOD']??'GET';
$message='';$success=false;
function field(string $key):string{
    $v=$_POST[$key]??null;
    if(!is_string($v)||strlen($v)>4096)throw new InvalidArgumentException('ورودی نامعتبر است.');
    return $v;
}
function privateFile(string $path,string $content):void{
    $mask=umask(0077);try{$f=fopen($path,'x');}finally{umask($mask);}
    if($f===false)throw new RuntimeException('Cannot create private file');
    try{if(!chmod($path,0600)||fwrite($f,$content)!==strlen($content)||!fflush($f))throw new RuntimeException('Cannot write private file');}finally{fclose($f);}
}
if($method==='GET'){
    $csrf=bin2hex(random_bytes(32));
    setcookie('dn_install_csrf',$csrf,['expires'=>0,'path'=>'/install.php','secure'=>$https,'httponly'=>true,'samesite'=>'Strict']);
}elseif($method==='POST'){
    if(!$ready)fail(503,'پیش‌نیازها کامل نیستند.');
    if((int)($_SERVER['CONTENT_LENGTH']??0)>16384)fail(413,'درخواست بیش از حد بزرگ است.');
    $csrf=$_COOKIE['dn_install_csrf']??'';
    if(!is_string($csrf)||!preg_match('/\A[a-f0-9]{64}\z/',$csrf)||!is_string($_POST['csrf']??null)||!hash_equals($csrf,$_POST['csrf']))fail(403,'درخواست نصب معتبر نیست.');
    if(!is_string($_POST['token']??null)||!hash_equals(token($tokenPath),$_POST['token']))fail(403,'مجوز نصب معتبر نیست.');
    try{
        $host=field('host');$port=field('port');$db=field('database');$user=field('db_user');$dbPass=field('db_password');
        $url=rtrim(field('app_url'),'/');$email=strtolower(trim(field('email')));$name=trim(field('name'));$orgName=trim(field('organization'));$password=field('password');
        // A deliberately restricted dotenv-safe alphabet; use a random long database password.
        if(!preg_match('/\A[A-Za-z0-9._-]{1,253}\z/',$host)||!ctype_digit($port)||(int)$port<1||(int)$port>65535||
           !preg_match('/\A[A-Za-z0-9_]{1,64}\z/',$db)||!preg_match('/\A[A-Za-z0-9_.-]{1,80}\z/',$user)||
           !preg_match('/\A[A-Za-z0-9._~!@%+=:\/?-]{16,128}\z/',$dbPass))throw new InvalidArgumentException('مشخصات اتصال یا قالب رمز پایگاه داده نامعتبر است.');
        if(!preg_match('/\Ahttps:\/\/[A-Za-z0-9.-]+(?::[0-9]{1,5})?\z/',$url)&&!($ci&&$url==='http://127.0.0.1:8098'))throw new InvalidArgumentException('نشانی اصلی HTTPS بدون مسیر وارد شود.');
        if(!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($email)>254||$name===''||mb_strlen($name)>200||$orgName===''||mb_strlen($orgName)>200||
           strlen($password)<12||strlen($password)>72||str_contains($password,"\0")||$password!==field('confirm'))throw new InvalidArgumentException('مشخصات مالک یا تأیید رمز نامعتبر است.');
        $port=(string)(int)$port;
    }catch(InvalidArgumentException $e){http_response_code(422);$message=$e->getMessage();}
    if($message===''){
        $lock=fopen($base.'/install.lock','c');
        if($lock===false||!flock($lock,LOCK_EX|LOCK_NB))fail(409,'نصب دیگری در حال اجرا است.');
        chmod($base.'/install.lock',0600);
        $guard=null;$started=false;
        try{
            if(existsState($base)||token($tokenPath)===''||!hash_equals(token($tokenPath),$_POST['token']))fail(404,'نصب‌کننده در دسترس نیست.');
            $guard=new PDO("mysql:host=$host;port=$port;dbname=$db;charset=utf8mb4",$user,$dbPass,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_TIMEOUT=>5]);
            $lockName='dn-install-'.substr(hash('sha256',$db),0,40);
            $q=$guard->prepare('SELECT GET_LOCK(?,0)');$q->execute([$lockName]);if((int)$q->fetchColumn()!==1)throw new RuntimeException('Database busy');$q->closeCursor();
            if((int)$guard->query('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE()')->fetchColumn()!==0)throw new RuntimeException('Database not empty');
            // From here on failure is sticky: MySQL DDL cannot be rolled back across statements.
            privateFile($base.'/install.pending',"started\n");$started=true;
            $key='base64:'.base64_encode(random_bytes(32));
            $env="APP_NAME=DanehNegar\nAPP_ENV=production\nAPP_DEBUG=false\nAPP_KEY=$key\nAPP_URL=$url\nAPP_LOCALE=fa\nAPP_FALLBACK_LOCALE=en\nLOG_CHANNEL=stderr\nDB_CONNECTION=mysql\nDB_HOST=$host\nDB_PORT=$port\nDB_DATABASE=$db\nDB_USERNAME=$user\nDB_PASSWORD=\"$dbPass\"\nDB_COLLATION=utf8mb4_bin\nDN_EXPERIMENTAL_MYSQL=true\nSESSION_DRIVER=file\nSESSION_SECURE_COOKIE=".($ci?'false':'true')."\nCACHE_STORE=file\nQUEUE_CONNECTION=sync\n";
            privateFile($base.'/.env',$env);
            require $base.'/vendor/autoload.php';
            $app=require $base.'/bootstrap/app.php';$app->usePublicPath($public);
            $kernel=$app->make(\Illuminate\Contracts\Console\Kernel::class);$kernel->bootstrap();
            $config=$app->make('config');
            $connection=$config->get('database.connections.mysql');
            if($config->get('database.default')!=='mysql'||($connection['url']??null)||($connection['unix_socket']??'')!==''||
               $connection['host']!==$host||(string)$connection['port']!==(string)(int)$port||$connection['database']!==$db||$connection['username']!==$user||$connection['password']!==$dbPass||
               $config->get('app.key')!==$key||$config->get('app.debug')!==false||$config->get('app.url')!==$url)throw new RuntimeException('Environment override');
            if($kernel->call('migrate',['--force'=>true],new \Symfony\Component\Console\Output\NullOutput())!==0)throw new RuntimeException('Migration failed');
            $org=(string)\Illuminate\Support\Str::uuid();$id=(string)\Illuminate\Support\Str::uuid();
            \Illuminate\Support\Facades\DB::transaction(function()use($id,$org,$email,$name,$orgName,$password){
                \App\Models\User::create(['id'=>$id,'email'=>$email,'name'=>$name,'password'=>\Illuminate\Support\Facades\Hash::make($password)]);
                \Illuminate\Support\Facades\DB::table('organizations')->insert(['id'=>$org,'name'=>$orgName]);
                \Illuminate\Support\Facades\DB::table('branches')->insert(['organization_id'=>$org,'id'=>'main','name'=>'شعبه اصلی']);
                \Illuminate\Support\Facades\DB::table('members')->insert(['organization_id'=>$org,'user_id'=>$id,'branch_id'=>null,'role'=>'owner','active'=>1]);
            });
            privateFile($base.'/install.complete',"installed\n");
            if(!unlink($base.'/install.pending'))throw new RuntimeException('Cannot finalize');
            @unlink($tokenPath);
            setcookie('dn_install_csrf','',['expires'=>1,'path'=>'/install.php','secure'=>$https,'httponly'=>true,'samesite'=>'Strict']);
            $success=true;
        }catch(Throwable $e){
            // Do not log exceptions or request payloads: they may contain database credentials.
            if($started||file_exists($base.'/install.pending'))fail(503,'نصب کامل نشد. نصب قفل شد؛ راهنمای بازیابی خصوصی را بررسی کنید.');
            http_response_code(422);$message='اتصال برقرار نشد یا پایگاه داده خالی و آماده نیست.';
        }finally{$guard=null;flock($lock,LOCK_UN);fclose($lock);}
    }
}else{header('Allow: GET, POST');fail(405,'روش درخواست مجاز نیست.');}
function h(string $s):string{return htmlspecialchars($s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
?>
<!doctype html><html lang="fa" dir="rtl"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>نصب دانه‌نگار</title>
<style>:root{color-scheme:light dark}*{box-sizing:border-box}body{font:15px/1.8 Tahoma,sans-serif;background:#121817;color:#f4f1eb;margin:0}main{max-width:740px;margin:32px auto;padding:24px;border:1px solid #34423b;border-radius:16px;background:#1b2522}h1,h2{margin:0 0 12px}p,small{color:#a8c6b4}fieldset{border:1px solid #34423b;border-radius:12px;padding:14px;margin:12px 0;display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}label{display:grid;gap:4px}input{width:100%;padding:10px;border:1px solid #50685c;border-radius:8px;background:#121817;color:#f4f1eb;font:inherit}button,a.cta{display:block;width:100%;background:#a8c6b4;color:#121817;padding:12px;border:0;border-radius:10px;text-decoration:none;text-align:center;font:inherit;font-weight:bold}ul{padding-inline-start:24px}.error{color:#ffb4a7}.wide{grid-column:1/-1}a{color:#c9a77c} @media(max-width:550px){main{margin:10px;padding:14px}fieldset{grid-template-columns:1fr}}</style>
<main><small dir="ltr">DANEHNEGAR / SETUP</small><h1>راه‌اندازی دانه‌نگار</h1>
<?php if($success):?><h2>نصب با موفقیت انجام شد.</h2><p>حساب مالک ساخته شد و نصب‌کننده قفل شد.</p><a class="cta" href="/login">ورود به فضای کار</a>
<?php else:?><p>نسخه آزمایشی؛ پایگاه داده تازه و خالی لازم است.</p><h2>پیش‌نیازها</h2><ul><?php foreach($checks as $label=>$ok):?><li><?=h($label)?> — <?=$ok?'آماده':'نیازمند بررسی'?></li><?php endforeach?></ul>
<?php if($message!==''):?><p class="error" role="alert"><?=h($message)?></p><?php endif?>
<?php if($ready):?><form method="post" action="/install.php" autocomplete="off"><input type="hidden" name="csrf" value="<?=h($csrf)?>">
<fieldset><legend>مجوز نصب</legend><label class="wide">رمز یک‌بارمصرف نصب<input type="password" name="token" required autocomplete="off"></label></fieldset>
<fieldset><legend>اتصال MySQL / MariaDB</legend><label>میزبان<input name="host" value="localhost" dir="ltr" required></label><label>پورت<input name="port" value="3306" dir="ltr" required></label><label>نام پایگاه داده<input name="database" dir="ltr" required></label><label>نام کاربر پایگاه داده<input name="db_user" dir="ltr" required></label><label class="wide">رمز پایگاه داده<input type="password" name="db_password" required></label></fieldset>
<fieldset><legend>فضای کار و مالک</legend><label class="wide">نشانی HTTPS سایت<input name="app_url" dir="ltr" placeholder="https://example.com" required></label><label>نام کسب‌وکار<input name="organization" required></label><label>نام مالک<input name="name" required></label><label class="wide">ایمیل<input type="email" name="email" dir="ltr" required></label><label>رمز مالک (۱۲ تا ۷۲ بایت)<input name="password" type="password" autocomplete="new-password" required></label><label>تکرار رمز<input name="confirm" type="password" autocomplete="new-password" required></label></fieldset><button type="submit">بررسی اتصال و نصب</button></form><?php endif;endif?>
<footer><p>طراحی و برنامه‌نویسی: م. امین عسکری | <a href="https://AminAskariX.ir">AminAskariX.ir</a><br><span dir="ltr">PERSIAN ROOTS. DIGITAL FUTURE.</span><br>ریشه‌های ایرانی، آینده دیجیتال.</p></footer></main></html>
