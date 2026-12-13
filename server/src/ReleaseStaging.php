<?php
declare(strict_types=1);
namespace DanehNegar\Domain;
use RuntimeException;
use Throwable;
use ZipArchive;

/** Extract only a verified private copy. No live file writes or candidate code execution. */
final class ReleaseStaging {
    private static function mkdir(string $path):void{
        if(is_dir($path)&&!is_link($path))return;
        if(!mkdir($path,0700,true))throw new RuntimeException('Cannot create staging directory');
    }
    private static function copy(string $from,string $to,int $limit):void{
        clearstatcache(true,$from);
        if(!is_file($from)||is_link($from)||(fileperms($from)&0077)!==0||filesize($from)>$limit)throw new RuntimeException('Private source file required');
        $in=fopen($from,'rb');if(!$in)throw new RuntimeException('Cannot read source');
        $out=null;
        try{
            $out=fopen($to,'xb');if(!$out)throw new RuntimeException('Cannot write snapshot');
            $n=stream_copy_to_stream($in,$out,$limit+1);
            if($n===false||$n>$limit||!feof($in)||!fflush($out))throw new RuntimeException('Snapshot copy failed');
        }finally{if(is_resource($out))fclose($out);fclose($in);}
    }
    private static function cleanup(string $path):void{
        if(!is_dir($path)||is_link($path))return;
        $it=new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($path,\FilesystemIterator::SKIP_DOTS),\RecursiveIteratorIterator::CHILD_FIRST);
        foreach($it as $entry){if($entry->isDir()&&!$entry->isLink())@rmdir($entry->getPathname());else @unlink($entry->getPathname());}
        @rmdir($path);
    }
    /** Read-only re-verification of actual extracted bytes against the signed archive. */
    public static function check(string $root,string $key,string $installed,?string $currentMigrations=null):array{
        $candidate=$root.'/candidate';$tree=$candidate.'/tree';
        foreach([$root,$candidate,$tree,$candidate.'/signed'] as $dir)if(!is_dir($dir)||is_link($dir)||(fileperms($dir)&0077)!==0)throw new RuntimeException('Private candidate required');
        $m=ReleasePreflight::verify($candidate.'/signed',$key,$installed);
        $receipt=json_decode(InstanceBackup::readFile($candidate.'/receipt.json',262144),true,64,JSON_THROW_ON_ERROR);
        $inventory=InstanceBackup::readFile($candidate.'/files.json',33554432);
        if(!is_array($receipt)||($receipt['state']??null)!=='staged-not-active'||($receipt['from_revision']??null)!==$installed||($receipt['to_revision']??null)!==$m['to_revision']||($receipt['package_sha256']??null)!==$m['sha256']||($receipt['inventory_sha256']??null)!==hash('sha256',$inventory))throw new RuntimeException('Candidate receipt mismatch');
        $actual=[];
        $it=new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($tree,\FilesystemIterator::SKIP_DOTS),\RecursiveIteratorIterator::SELF_FIRST);
        foreach($it as $e){
            if($e->isLink()||(!$e->isDir()&&!$e->isFile())||($e->getPerms()&0077)!==0)throw new RuntimeException('Unsafe extracted entry');
            if($e->isFile())$actual[substr($e->getPathname(),strlen($tree)+1)]=$e->getPathname();
            if(count($actual)>100000)throw new RuntimeException('Candidate entry limit');
        }
        $zip=new ZipArchive();if($zip->open($candidate.'/signed/package.zip',ZipArchive::RDONLY|ZipArchive::CHECKCONS)!==true)throw new RuntimeException('Cannot open candidate ZIP');
        $files=[];$total=0;
        try{
            for($i=0;$i<$zip->numFiles;$i++){
                $stat=$zip->statIndex($i);if($stat===false)throw new RuntimeException('Missing entry');
                $name=$stat['name'];if(str_ends_with($name,'/'))continue;
                if(!isset($actual[$name])||filesize($actual[$name])!==$stat['size'])throw new RuntimeException('Extracted file missing or changed');
                $in=$zip->getStream($name);if(!$in)throw new RuntimeException('Cannot read signed entry');
                $ctx=hash_init('sha256');
                try{$n=hash_update_stream($ctx,$in,$stat['size']+1);}finally{fclose($in);}
                $digest=hash_final($ctx);
                if($n!==$stat['size']||!hash_equals($digest,hash_file('sha256',$actual[$name])))throw new RuntimeException('Extracted file digest mismatch');
                $files[$name]=['bytes'=>$n,'sha256'=>$digest];$total+=$n;unset($actual[$name]);
            }
        }finally{$zip->close();}
        ksort($files,SORT_STRING);
        if($actual||json_encode($files,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES)!==$inventory||($receipt['files']??null)!==count($files)||($receipt['bytes']??null)!==$total||$total!==$m['expanded_bytes']||!hash_equals($m['sha256'],hash_file('sha256',$candidate.'/signed/package.zip')))throw new RuntimeException('Candidate inventory mismatch');
        if($currentMigrations!==null&&self::migrationPlan($currentMigrations,$tree.'/danehnegar-private/server/laravel/database/migrations')!==($receipt['migration_plan']??null))throw new RuntimeException('Migration plan changed');
        return $receipt;
    }
    /** Compare migration source files only. This does not execute migrations. */
    public static function migrationPlan(string $current,string $next):array{
        $list=static function(string $dir):array{
            if(!is_dir($dir)||is_link($dir))throw new RuntimeException('Migration directory missing');
            $out=[];
            foreach(new \FilesystemIterator($dir,\FilesystemIterator::SKIP_DOTS) as $entry){
                if($entry->isLink()||!$entry->isFile()||!preg_match('/\A[0-9]{4}_[0-9]{2}_[0-9]{2}_[0-9]{6}_[a-z0-9_]+\.php\z/',$entry->getFilename()))throw new RuntimeException('Unexpected migration file');
                $out[$entry->getFilename()]=hash_file('sha256',$entry->getPathname());
            }
            if(!$out)throw new RuntimeException('Empty migration directory');
            ksort($out,SORT_STRING);return $out;
        };
        $old=$list($current);$new=$list($next);
        foreach($old as $name=>$digest)if(!isset($new[$name])||!hash_equals($digest,$new[$name]))throw new RuntimeException('Historical migration changed or removed');
        $added=array_keys(array_diff_key($new,$old));
        foreach($added as $name)if(strcmp($name,array_key_last($old))<=0)throw new RuntimeException('New migration is not append-only');
        return ['existing'=>count($old),'new_migrations'=>$added,'requires_rehearsal'=>count($added)>0];
    }
    /** Caller holds the operator lock; root is an offline private directory. */
    public static function prepare(string $root,string $key,string $installed,?callable $backup=null,?string $currentMigrations=null):array{
        if(!is_dir($root)||is_link($root)||(fileperms($root)&0077)!==0)throw new RuntimeException('Private staging required');
        $candidate=$root.'/candidate';
        if(file_exists($candidate)||is_link($candidate))throw new RuntimeException('Candidate already exists');
        $work=$root.'/.stage-'.bin2hex(random_bytes(16));
        $mask=umask(0077);
        try{
            if(!mkdir($work,0700))throw new RuntimeException('Cannot create private workspace');
            try{
                $signed=$work.'/signed';self::mkdir($signed);
                self::copy($root.'/manifest.json',$signed.'/manifest.json',4096);
                self::copy($root.'/manifest.sig',$signed.'/manifest.sig',64);
                self::copy($root.'/package.zip',$signed.'/package.zip',ReleasePreflight::MAX_ZIP);
                // Verify the exact private bytes that will be read for extraction.
                $m=ReleasePreflight::verify($signed,$key,$installed);
                $tree=$work.'/tree';self::mkdir($tree);
                $space=disk_free_space($tree);
                if($space===false||$space<$m['expanded_bytes']+16777216)throw new RuntimeException('Insufficient staging space');
                $zip=new ZipArchive();
                if($zip->open($signed.'/package.zip',ZipArchive::RDONLY|ZipArchive::CHECKCONS)!==true)throw new RuntimeException('Cannot open verified ZIP');
                $files=[];$total=0;
                try{
                    for($i=0;$i<$zip->numFiles;$i++){
                        $s=$zip->statIndex($i);if($s===false)throw new RuntimeException('Entry missing');
                        $name=$s['name'];$relative=rtrim($name,'/');$parts=explode('/',$relative);
                        // Recheck path safety at the point of writing, even after preflight.
                        if($relative===''||strlen($name)>1024||preg_match('/[\x00-\x1f\x7f\\\\:]/',$name)||in_array('',$parts,true)||in_array('.',$parts,true)||in_array('..',$parts,true))throw new RuntimeException('Unsafe extraction path');
                        $dest=$tree.'/'.$relative;
                        if(str_ends_with($name,'/')){if($s['size']!==0)throw new RuntimeException('Invalid directory entry');self::mkdir($dest);continue;}
                        self::mkdir(dirname($dest));
                        $in=$zip->getStream($name);if(!$in)throw new RuntimeException('Cannot read ZIP entry');
                        $out=null;
                        try{
                            $out=fopen($dest,'xb');if(!$out)throw new RuntimeException('Cannot create extracted file');
                            $n=stream_copy_to_stream($in,$out,$s['size']+1);
                            if($n!==$s['size']||!feof($in)||!fflush($out))throw new RuntimeException('ZIP entry length mismatch');
                        }finally{if(is_resource($out))fclose($out);fclose($in);}
                        if(!hash_equals(sprintf('%08x',$s['crc']),hash_file('crc32b',$dest)))throw new RuntimeException('ZIP entry CRC mismatch');
                        $total+=$s['size'];if($total>ReleasePreflight::MAX_EXPANDED)throw new RuntimeException('Extraction limit');
                        $files[$relative]=['bytes'=>$s['size'],'sha256'=>hash_file('sha256',$dest)];
                    }
                }finally{$zip->close();}
                if($total!==$m['expanded_bytes']||!hash_equals($m['sha256'],hash_file('sha256',$signed.'/package.zip')))throw new RuntimeException('Staging integrity mismatch');
                ksort($files,SORT_STRING);
                $inventory=json_encode($files,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES);
                if(strlen($inventory)>33554432)throw new RuntimeException('File inventory exceeds limit');
                InstanceBackup::writeFile($work.'/files.json',$inventory);
                $plan=$currentMigrations===null?null:self::migrationPlan($currentMigrations,$tree.'/danehnegar-private/server/laravel/database/migrations');
                $receipt=['migration_plan'=>$plan,'format'=>1,'state'=>'staged-not-active','from_revision'=>$m['from_revision'],'to_revision'=>$m['to_revision'],'package_sha256'=>$m['sha256'],'inventory_sha256'=>hash('sha256',$inventory),'files'=>count($files),'bytes'=>$total,'created_at'=>gmdate('Y-m-d\TH:i:s\Z'),'backup'=>$backup?$backup():null];
                InstanceBackup::writeFile($work.'/receipt.json',json_encode($receipt,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES));
                // No replacement of an existing candidate. Caller serializes operator requests.
                if(file_exists($candidate)||is_link($candidate)||!rename($work,$candidate))throw new RuntimeException('Candidate publication failed');
                return $receipt;
            }catch(Throwable $e){self::cleanup($work);throw $e;}
        }finally{umask($mask);}
    }
}
