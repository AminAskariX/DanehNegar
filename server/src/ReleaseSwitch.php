<?php
declare(strict_types=1);
namespace DanehNegar\Domain;
use RuntimeException;
use Throwable;

/**
 * Experimental single-pointer deployment coordinator, for an isolated release store.
 * It does NOT migrate databases, execute releases, or alter the cPanel front controller.
 * Callbacks are trusted local orchestration code, not HTTP inputs.
 */
final class ReleaseSwitch {
    private string $root;
    private const STATES=['ready','pending','verified'];
    public function __construct(string $root){
        $real=realpath($root);
        if($real===false||!is_dir($root)||is_link($root)||(fileperms($real)&0077)!==0)throw new RuntimeException('Private release store required');
        $this->root=$real;
    }
    private static function revision(mixed $v):bool{return is_string($v)&&preg_match('/\A[a-f0-9]{40}\z/',$v)===1;}
    private function path(string $name):string{return $this->root.'/'.$name;}
    private function release(string $revision):string{
        if(!self::revision($revision))throw new RuntimeException('Invalid revision');
        $dir=$this->path('releases/'.$revision);
        $parent=$this->path('releases');
        if(!is_dir($parent)||is_link($parent)||!is_dir($dir)||is_link($dir)||realpath($dir)!==$dir||(fileperms($dir)&0077)!==0)throw new RuntimeException('Private release missing');
        $info=json_decode(InstanceBackup::readFile($dir.'/build-info.json',4096),true,16,JSON_THROW_ON_ERROR);
        if(($info['revision']??null)!==$revision)throw new RuntimeException('Release identity mismatch');
        return $dir;
    }
    private function locked(bool $write,callable $fn):mixed{
        $path=$this->path('switch.lock');
        if(is_link($path))throw new RuntimeException('Unsafe lock');
        $mask=umask(0077);try{$f=@fopen($path,'c');}finally{umask($mask);}
        if(!$f)throw new RuntimeException('Lock unavailable');
        try{
            if(!flock($f,($write?LOCK_EX:LOCK_SH)|LOCK_NB))throw new RuntimeException('Release switch busy');
            return $fn();
        }finally{flock($f,LOCK_UN);fclose($f);}
    }
    private function read():array{
        $s=json_decode(InstanceBackup::readFile($this->path('state.json'),4096),true,16,JSON_THROW_ON_ERROR);
        if(!is_array($s)||array_keys($s)!==['format','phase','active','previous','candidate','generation']||$s['format']!==1||!in_array($s['phase'],self::STATES,true)||!self::revision($s['active'])||!is_int($s['generation'])||$s['generation']<0||$s['generation']>=PHP_INT_MAX-1||($s['previous']!==null&&!self::revision($s['previous']))||($s['candidate']!==null&&!self::revision($s['candidate'])))throw new RuntimeException('Invalid release state');
        if($s['previous']===$s['active']||($s['phase']==='ready'&&$s['candidate']!==null)||($s['phase']!=='ready'&&($s['candidate']===null||$s['candidate']===$s['active'])))throw new RuntimeException('Inconsistent release state');
        return $s;
    }
    private function save(array $s):void{
        $path=$this->path('state.json');
        if(is_link($path))throw new RuntimeException('Unsafe state file');
        $tmp=$this->path('.state-'.bin2hex(random_bytes(16)));
        InstanceBackup::writeFile($tmp,json_encode($s,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES));
        try{
            $f=fopen($tmp,'rb');if(!$f)throw new RuntimeException('State sync unavailable');
            try{if(!fsync($f))throw new RuntimeException('State sync failed');}finally{fclose($f);}
            if(!rename($tmp,$path))throw new RuntimeException('State publication failed');
            clearstatcache(true,$path);
        }finally{if(is_file($tmp))unlink($tmp);}
    }
    public function initialize(string $revision):array{
        return $this->locked(true,function()use($revision){
            if(file_exists($this->path('state.json'))||is_link($this->path('state.json')))throw new RuntimeException('Already initialized');
            $this->release($revision);
            $s=['format'=>1,'phase'=>'ready','active'=>$revision,'previous'=>null,'candidate'=>null,'generation'=>0];
            $this->save($s);return $s;
        });
    }
    public function status():array{return $this->locked(false,fn()=>$this->read());}
    /** Hold a shared lease through the entire request, not just pointer lookup. */
    public function serve(callable $request):mixed{
        return $this->locked(false,function()use($request){
            $s=$this->read();
            if($s['phase']!=='ready')throw new RuntimeException('Maintenance required');
            return $request($this->release($s['active']),$s);
        });
    }
    /** Static files only. Do not use this method to boot a historical application. */
    public function servePublishedAsset(string $revision,callable $read):mixed{
        return $this->locked(false,function()use($revision,$read){
            $s=$this->read();
            if($s['phase']!=='ready')throw new RuntimeException('Maintenance required');
            if(!self::revision($revision)||($revision!==$s['active']&&$revision!==$s['previous']))throw new RuntimeException('Asset revision unavailable');
            return $read($this->release($revision),$s);
        });
    }
    /** For this prototype only schema-identical, code-only updates may be considered. */
    public function begin(string $expected,string $target,int $generation,callable $verify):array{
        return $this->locked(true,function()use($expected,$target,$generation,$verify){
            $s=$this->read();
            if($s['phase']!=='ready'||$s['active']!==$expected||$s['generation']!==$generation||$target===$expected)throw new RuntimeException('Stale or busy release state');
            $current=$this->release($expected);$next=$this->release($target);
            // Caller must verify signature, exact files, schema equivalence and fresh backup.
            if($verify($current,$next)!==true)throw new RuntimeException('Release verification rejected');
            $s['phase']='pending';$s['candidate']=$target;$s['generation']++;
            $this->save($s);return $s;
        });
    }
    /** Health probe runs with public requests blocked. False/exception leaves pending. */
    public function probe(int $generation,callable $health):array{
        return $this->locked(true,function()use($generation,$health){
            $s=$this->read();
            if($s['phase']!=='pending'||$s['generation']!==$generation)throw new RuntimeException('No matching pending release');
            if($health($this->release($s['candidate']))!==true)throw new RuntimeException('Candidate health rejected');
            $s['phase']='verified';$this->save($s);return $s;
        });
    }
    /** Recheck immediately before the single atomic pointer publication. */
    public function activate(int $generation,callable $recheck):array{
        return $this->locked(true,function()use($generation,$recheck){
            $s=$this->read();
            if($s['phase']!=='verified'||$s['generation']!==$generation)throw new RuntimeException('Verified candidate required');
            if($recheck($this->release($s['active']),$this->release($s['candidate']))!==true)throw new RuntimeException('Final verification rejected');
            $s['previous']=$s['active'];$s['active']=$s['candidate'];$s['candidate']=null;$s['phase']='ready';$s['generation']++;
            $this->save($s);return $s;
        });
    }
    /** Abort only before traffic is admitted to the candidate. Never rewind live data. */
    public function abort(int $generation):array{
        return $this->locked(true,function()use($generation){
            $s=$this->read();
            if($s['phase']==='ready'||$s['generation']!==$generation)throw new RuntimeException('No matching interrupted activation');
            $this->release($s['active']);
            $s['candidate']=null;$s['phase']='ready';$s['generation']++;
            $this->save($s);return $s;
        });
    }
}
