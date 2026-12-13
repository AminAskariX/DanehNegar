<?php
declare(strict_types=1);
ini_set('display_errors','0');
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
header('X-Frame-Options: DENY');
header('Content-Type: text/html; charset=UTF-8');
$base=__DIR__;
function reject(int $status,string $msg=''):never{http_response_code($status);echo htmlspecialchars($msg,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');exit;}
function h(string $s):string{return htmlspecialchars($s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function input(string $k,int $max=128):string{$v=$_POST[$k]??null;if(!is_string($v)||strlen($v)>$max)reject(422,'ورودی نامعتبر است.');return $v;}
function readToken(string $path):string{
    if(!is_file($path)||is_link($path)||!is_readable($path)||filesize($path)>128||(fileperms($path)&0077)!==0)return '';
    $v=trim((string)@file_get_contents($path));
    return preg_match('/\A[a-f0-9]{64}\z/',$v)?$v:'';
}
$public=realpath(dirname($base,3).'/public_html');
if(!$public||realpath((string)($_SERVER['DOCUMENT_ROOT']??''))!==$public||!is_file($base.'/.env')||!is_file($base.'/install.complete')||is_file($base.'/install.pending'))reject(404);
$https=in_array(strtolower((string)($_SERVER['HTTPS']??'')),['on','1'],true);
$ci=PHP_SAPI==='cli-server'&&getenv('DN_INSTALLER_CI')==='1'&&in_array($_SERVER['REMOTE_ADDR']??'',['127.0.0.1','::1'],true);
if(!$https&&!$ci)reject(403);
$tokenPath=$base.'/operator.token';$token=readToken($tokenPath);
if($token==='')reject(404);
$dir=$base.'/operator-backups';
if(is_link($dir)||!is_dir($dir)||!is_writable($dir)||(fileperms($dir)&0077)!==0)reject(503,'پوشه خصوصی پشتیبان آماده نیست.');
$method=$_SERVER['REQUEST_METHOD']??'GET';$authorized=false;$notice='';$summary=null;$release=null;$candidate=null;$files=[];
$maintenance=$base.'/maintenance.flag';
if($method==='GET'){
    $csrf=bin2hex(random_bytes(32));
    setcookie('dn_operator_csrf',$csrf,['path'=>'/operator.php','secure'=>$https,'httponly'=>true,'samesite'=>'Strict']);
}elseif($method==='POST'){
    if((int)($_SERVER['CONTENT_LENGTH']??0)>4096)reject(413);
    $csrf=$_COOKIE['dn_operator_csrf']??'';
    if(!is_string($csrf)||!preg_match('/\A[a-f0-9]{64}\z/',$csrf)||!hash_equals($csrf,input('csrf'))||!hash_equals($token,input('token')))reject(403,'مجوز معتبر نیست.');
    $authorized=true;$action=input('action');
    // No persistent browser authorization; every action requires the out-of-band operator token.
    $mask=umask(0077);try{$gate=@fopen($base.'/runtime.lock','c');}finally{umask($mask);}
    if(!$gate||!flock($gate,LOCK_EX|LOCK_NB))reject(409,'درخواست فعال است؛ دوباره تلاش کنید.');
    try{
        clearstatcache(true,$tokenPath);
        if(!hash_equals(readToken($tokenPath),input('token')))reject(403);
        if($action==='maintenance-on'){
            if(!is_file($maintenance)){
                $mask=umask(0077);try{$f=@fopen($maintenance,'x');}finally{umask($mask);}
                if(!$f)throw new RuntimeException('Cannot create maintenance flag');
                fclose($f);
            }
            $notice='حالت نگهداری فعال شد.';
        }elseif($action==='maintenance-off'){
            if(is_file($maintenance)&&!unlink($maintenance))throw new RuntimeException('Cannot clear maintenance flag');
            $notice='برنامه فعال شد.';
        }elseif(in_array($action,['backup','inspect','download'],true)){
            require_once $base.'/vendor/autoload.php';
            if($action==='backup'){
                $hex=input('key');
                if(!preg_match('/\A[a-fA-F0-9]{64}\z/',$hex))reject(422,'کلید پشتیبان باید ۶۴ کاراکتر هگز تصادفی باشد.');
                if(count(glob($dir.'/dn-*.dnb')?:[])>=100)throw new RuntimeException('Backup directory limit reached');
                $app=require $base.'/bootstrap/app.php';$app->usePublicPath($public);
                $app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
                $blob=\DanehNegar\Domain\InstanceBackup::snapshot(\Illuminate\Support\Facades\DB::connection()->getPdo(),hex2bin($hex));
                $name='dn-'.gmdate('Ymd-His').'-'.bin2hex(random_bytes(8)).'.dnb';
                \DanehNegar\Domain\InstanceBackup::writeFile($dir.'/'.$name,$blob);
                $notice='پشتیبان رمزنگاری‌شده ایجاد شد.';
            }else{
                $name=input('file');
                if(!preg_match('/\Adn-[0-9]{8}-[0-9]{6}-[a-f0-9]{16}\.dnb\z/',$name))reject(422,'نام فایل معتبر نیست.');
                $blob=\DanehNegar\Domain\InstanceBackup::readFile($dir.'/'.$name);
                if($action==='download'){
                    header('Content-Type: application/octet-stream');
                    header('Content-Disposition: attachment; filename="'.$name.'"');
                    header('Content-Length: '.strlen($blob));
                    echo $blob;exit;
                }
                $hex=input('key');
                if(!preg_match('/\A[a-fA-F0-9]{64}\z/',$hex))reject(422,'کلید پشتیبان معتبر نیست.');
                $d=\DanehNegar\Domain\InstanceBackup::open($blob,hex2bin($hex));
                $summary=['file'=>$name,'created_at'=>(string)($d['created_at']??''),'tables'=>count($d['rows']),'rows'=>array_sum(array_map('count',$d['rows']))];
                $notice='اصالت فایل تأیید شد؛ سازگاری مقصد و بازیابی هنوز بررسی نشده‌اند.';
            }
        }elseif($action==='stage-release'){
            if(!is_file($maintenance))reject(409,'ابتدا حالت نگهداری را فعال کنید.');
            $hex=input('key');
            if(!preg_match('/\A[a-fA-F0-9]{64}\z/',$hex))reject(422,'کلید پشتیبان معتبر نیست.');
            if(input('confirm')!=='STAGE')reject(422,'تأیید آماده‌سازی لازم است.');
            require_once $base.'/vendor/autoload.php';
            $info=json_decode((string)@file_get_contents($base.'/build-info.json'),true);
            $candidate=\DanehNegar\Domain\ReleaseStaging::prepare($base.'/operator-updates',$base.'/release-public.key',(string)($info['revision']??''),function()use($base,$public,$dir,$hex){
                if(count(glob($dir.'/dn-*.dnb')?:[])>=100)throw new RuntimeException('Backup directory limit reached');
                $app=require $base.'/bootstrap/app.php';$app->usePublicPath($public);
                $app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
                $blob=\DanehNegar\Domain\InstanceBackup::snapshot(\Illuminate\Support\Facades\DB::connection()->getPdo(),hex2bin($hex));
                $name='dn-'.gmdate('Ymd-His').'-'.bin2hex(random_bytes(8)).'.dnb';
                \DanehNegar\Domain\InstanceBackup::writeFile($dir.'/'.$name,$blob);
                return ['file'=>$name,'sha256'=>hash('sha256',$blob)];
            },$base.'/database/migrations');
            $notice='نسخه در محیط خصوصی آماده شد و پشتیبان پیش از ارتقا ایجاد شد؛ برنامه فعال تغییر نکرد.';
        }elseif($action==='check-candidate'){
            require_once $base.'/vendor/autoload.php';
            $info=json_decode((string)@file_get_contents($base.'/build-info.json'),true);
            $candidate=\DanehNegar\Domain\ReleaseStaging::check($base.'/operator-updates',$base.'/release-public.key',(string)($info['revision']??''),$base.'/database/migrations');
            $b=$candidate['backup']??null;$name=$b['file']??'';
            if(!is_string($name)||!preg_match('/\Adn-[0-9]{8}-[0-9]{6}-[a-f0-9]{16}\.dnb\z/',$name))throw new RuntimeException('Backup receipt missing');
            $hex=input('key');if(!preg_match('/\A[a-fA-F0-9]{64}\z/',$hex))reject(422,'کلید پشتیبان معتبر نیست.');
            $blob=\DanehNegar\Domain\InstanceBackup::readFile($dir.'/'.$name);
            if(!hash_equals((string)($b['sha256']??''),hash('sha256',$blob)))throw new RuntimeException('Backup digest mismatch');
            \DanehNegar\Domain\InstanceBackup::open($blob,hex2bin($hex));
            $notice='فایل‌های آماده‌شده و اصالت پشتیبان دوباره تأیید شدند؛ این بررسی مجوز فعال‌سازی نیست.';
        }elseif($action==='verify-release'){
            require_once $base.'/vendor/autoload.php';
            $info=json_decode((string)@file_get_contents($base.'/build-info.json'),true);
            $release=\DanehNegar\Domain\ReleasePreflight::verify($base.'/operator-updates',$base.'/release-public.key',(string)($info['revision']??''));
            $notice='امضا، نسخه مبدأ و اثرانگشت بسته تأیید شد؛ هیچ فایلی نصب نشده است.';
        }elseif($action!=='view')reject(422,'عملیات نامعتبر است.');
        $names=glob($dir.'/dn-*.dnb')?:[];rsort($names,SORT_STRING);
        foreach(array_slice($names,0,100) as $p){
            if(is_link($p)||!is_file($p)||(fileperms($p)&0077)!==0||!preg_match('/\Adn-[0-9]{8}-[0-9]{6}-[a-f0-9]{16}\.dnb\z/',basename($p)))continue;
            $files[]=['name'=>basename($p),'bytes'=>filesize($p)];
        }
    }catch(Throwable $e){http_response_code(422);$notice='عملیات انجام نشد. کلید، فایل، فضای ذخیره‌سازی و تنظیمات را بررسی کنید.';}
    finally{flock($gate,LOCK_UN);fclose($gate);}
}else{header('Allow: GET, POST');reject(405);}
$build=json_decode((string)@file_get_contents($base.'/build-info.json'),true);
function hidden(string $csrf):void{echo '<input type="hidden" name="csrf" value="'.h($csrf).'"><label>توکن مدیر زیرساخت<input name="token" type="password" required autocomplete="off"></label>';}
?>
<!doctype html><html lang="fa" dir="rtl"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>نگهداری دانه‌نگار</title>
<style>*{box-sizing:border-box}body{margin:0;background:#121817;color:#f4f1eb;font:15px/1.8 Tahoma,sans-serif}main{max-width:880px;margin:auto;padding:20px}section{background:#1b2522;border:1px solid #34423b;border-radius:14px;padding:16px;margin:12px 0}label{display:grid;gap:4px;margin:8px 0}input,select,button{width:100%;padding:10px;border:1px solid #50685c;border-radius:8px;background:#121817;color:#f4f1eb;font:inherit}button{background:#a8c6b4;color:#121817;font-weight:bold}p,small{color:#a8c6b4}code{overflow-wrap:anywhere;direction:ltr;display:inline-block}article{border-top:1px solid #34423b;padding:10px 0}h1,h2{margin:0}</style>
<main><small dir="ltr">DANEHNEGAR / SERVER OPERATIONS</small><h1>مدیریت زیرساخت</h1><p>مخصوص مدیر هاست؛ بدون وابستگی به حساب سازمان.</p>
<?php if($notice!==''):?><section role="status"><?=h($notice)?></section><?php endif?>
<section><form method="post" action="/operator.php"><?php hidden($csrf);?><button name="action" value="view">مشاهده وضعیت و پشتیبان‌ها</button></form></section>
<?php if($authorized):?>
<section><h2>وضعیت نسخه</h2><p>کانال: آزمایشی · <code><?=h((string)($build['revision']??'unknown'))?></code></p><p>حالت نگهداری: <?=is_file($maintenance)?'فعال':'غیرفعال'?></p><form method="post" action="/operator.php"><?php hidden($csrf);?><button name="action" value="<?=is_file($maintenance)?'maintenance-off':'maintenance-on'?>"><?=is_file($maintenance)?'خروج از نگهداری':'فعال‌سازی نگهداری'?></button></form></section>
<section><h2>پشتیبان رمزنگاری‌شده</h2><p>کلید تصادفی ۳۲ بایتی را جدا از فایل نگه دارید. کلید ذخیره نمی‌شود.</p><form method="post" action="/operator.php"><?php hidden($csrf);?><label>کلید پشتیبان (۶۴ کاراکتر هگز)<input name="key" type="password" autocomplete="off" required></label><button name="action" value="backup">ایجاد پشتیبان</button></form></section>
<section><h2>پشتیبان‌های اخیر</h2><p>حداکثر ۱۰۰ فایل؛ دانلود فقط به صورت رمزنگاری‌شده.</p><?php if(!$files):?><p>فایلی موجود نیست.</p><?php else:?><form method="post" action="/operator.php"><?php hidden($csrf);?><label>فایل<select name="file"><?php foreach($files as $f):?><option value="<?=h($f['name'])?>"><?=h($f['name'])?> — <?=$f['bytes']?> bytes</option><?php endforeach?></select></label><button name="action" value="download">دریافت فایل رمزنگاری‌شده</button><label>کلید برای بررسی اصالت<input name="key" type="password" autocomplete="off"></label><button name="action" value="inspect">بررسی اصالت</button></form><?php endif?>
<?php if($summary):?><article><code><?=h($summary['file'])?></code><p><?=h($summary['created_at'])?> · <?=$summary['tables']?> جدول · <?=$summary['rows']?> ردیف</p></article><?php endif?></section>
<section><h2>اعتبارسنجی بسته ارتقا</h2><p>کلید عمومی مورد اعتماد و سه فایل بسته را از طریق File Manager در مسیر خصوصی قرار دهید. این بررسی فقط خواندنی است.</p><form method="post" action="/operator.php"><?php hidden($csrf);?><button name="action" value="verify-release">بررسی امضای بسته ارتقا</button></form><?php if($release):?><article><p>نسخه مقصد: <code><?=h($release['to_revision'])?></code></p><p>SHA-256: <code><?=h($release['sha256'])?></code></p><p><?=$release['entries']?> فایل و پوشه · <?=$release['size']?> bytes</p></article><?php endif?><form method="post" action="/operator.php"><?php hidden($csrf);?><label>کلید تصادفی پشتیبان پیش از ارتقا<input name="key" type="password" autocomplete="off" required></label><label>برای تأیید عبارت STAGE را وارد کنید<input name="confirm" required dir="ltr"></label><button name="action" value="stage-release">آماده‌سازی خصوصی و پشتیبان پیش از ارتقا</button></form><form method="post" action="/operator.php"><?php hidden($csrf);?><label>کلید پشتیبان ثبت‌شده<input name="key" type="password" autocomplete="off" required></label><button name="action" value="check-candidate">بررسی دوباره نسخه آماده و پشتیبان</button></form><?php if($candidate):?><article><p>نسخه آماده: <code><?=h($candidate['to_revision'])?></code></p><p>پشتیبان: <code><?=h($candidate['backup']['file'])?></code></p><p><?=$candidate['files']?> فایل؛ هنوز فعال نشده است.</p><p>مهاجرت‌های جدید: <?=count($candidate['migration_plan']['new_migrations'])?> · مهاجرت‌های قبلی بدون تغییر هستند.</p><?php foreach($candidate['migration_plan']['new_migrations'] as $migration):?><p><code><?=h($migration)?></code></p><?php endforeach?></article><?php endif?><p>نصب بسته، مهاجرت و بازیابی تحت وب هنوز غیرفعال‌اند.</p></section><?php endif?>
<footer><p>طراحی و برنامه‌نویسی: م. امین عسکری | AminAskariX.ir<br><span dir="ltr">PERSIAN ROOTS. DIGITAL FUTURE.</span><br>ریشه‌های ایرانی، آینده دیجیتال.</p></footer></main></html>
