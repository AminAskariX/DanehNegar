<?php
declare(strict_types=1);
namespace DanehNegar\Domain;

/** Community has no commercial trust root. A private owner build may pin
 * the owner's Ed25519 public key here. Never put the secret in an app. */
final class EditionPolicy {
    private const OWNER_PUBLIC_KEY_HEX = '';
    public static function local(array $server):bool{
        $host=$server['HTTP_HOST']??'';
        if(!is_string($host)||!preg_match('/\A(?:localhost|127\.0\.0\.1|\[::1\])(?::[0-9]{1,5})?\z/i',$host))return false;
        if(!in_array($server['REMOTE_ADDR']??null,['127.0.0.1','::1'],true))return false;
        if(isset($server['SERVER_ADDR'])&&!in_array($server['SERVER_ADDR'],['127.0.0.1','::1'],true))return false;
        foreach(['HTTP_FORWARDED','HTTP_X_FORWARDED_FOR','HTTP_X_FORWARDED_HOST','HTTP_X_FORWARDED_PROTO','HTTP_X_REAL_IP','HTTP_VIA'] as $name)if(isset($server[$name]))return false;
        return true;
    }
    /** Canonical JSON, exact HTTPS host, validity window and detached signature.
     * Only the caller's pinned trust root is authoritative. No environment override. */
    public static function verifyPermit(string $json,string $signature,string $publicKeyHex,array $server,int $now):bool{
        if(!function_exists('sodium_crypto_sign_verify_detached')||strlen($json)>4096||strlen($signature)!==64||!preg_match('/\A[a-f0-9]{64}\z/',$publicKeyHex))return false;
        try{
            if(!sodium_crypto_sign_verify_detached($signature,$json,hex2bin($publicKeyHex)))return false;
            $p=json_decode($json,true,16,JSON_THROW_ON_ERROR);
            if(!is_array($p)||array_keys($p)!==['format','product','edition','host','license_id','not_before','expires_at']||json_encode($p,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES)!==$json)return false;
            if($p['format']!==1||$p['product']!=='DanehNegar'||$p['edition']!=='owner-commercial'||!is_string($p['host'])||!preg_match('/\A(?=.{1,253}\z)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\z/',$p['host'])||!is_string($p['license_id'])||!preg_match('/\A[a-f0-9]{32}\z/',$p['license_id']))return false;
            if(!is_int($p['not_before'])||!is_int($p['expires_at'])||$p['not_before']<0||$p['not_before']>$now||$p['expires_at']<=$now||$p['expires_at']-$p['not_before']>366*86400)return false;
            return ($server['HTTP_HOST']??null)===$p['host']&&in_array($server['HTTPS']??null,['on','1'],true);
        }catch(\Throwable){return false;}
    }
    public static function allowed(array $server,string $privateApp):bool{
        if(self::local($server))return true;
        if(self::OWNER_PUBLIC_KEY_HEX==='')return false;
        $files=[];
        foreach(['deployment.json'=>4096,'deployment.sig'=>64] as $name=>$max){
            $path=$privateApp.'/'.$name;
            if(!is_file($path)||is_link($path)||(fileperms($path)&0077)!==0||filesize($path)>$max)return false;
            $raw=@file_get_contents($path,false,null,0,$max+1);if($raw===false||strlen($raw)>$max)return false;$files[]=$raw;
        }
        return self::verifyPermit($files[0],$files[1],self::OWNER_PUBLIC_KEY_HEX,$server,time());
    }
    public static function enforce(array $server,string $privateApp):void{
        if(self::allowed($server,$privateApp))return;
        http_response_code(403);header('Cache-Control: no-store');header('Content-Type: text/plain; charset=UTF-8');
        exit('DanehNegar Community: local non-commercial use only. Contact AminAskariX.ir for commercial permission.');
    }
}
