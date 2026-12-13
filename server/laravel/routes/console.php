<?php
declare(strict_types=1);
use App\Models\User;
use App\Services\ServiceTransaction;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

Artisan::command('dn:provision {email} {name}',function(){
    $email=strtolower(trim((string)$this->argument('email')));
    $name=trim((string)$this->argument('name'));
    if(!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($email)>254||$name===''||mb_strlen($name)>200){
        $this->error('Invalid email or name');return 1;
    }
    $password=$this->secret('Password (12–72 bytes)');
    $confirm=$this->secret('Confirm password');
    if(!is_string($password)||strlen($password)<12||strlen($password)>72||$password!==$confirm){
        $this->error('Invalid password or confirmation');return 1;
    }
    if(User::where('email',$email)->exists()){$this->error('Account exists; no changes made');return 1;}
    $org=(string)Str::uuid();$id=(string)Str::uuid();
    DB::transaction(function()use($id,$org,$email,$name,$password){
        User::create(['id'=>$id,'email'=>$email,'name'=>$name,'password'=>Hash::make($password)]);
        DB::table('organizations')->insert(['id'=>$org]);
        DB::table('branches')->insert(['organization_id'=>$org,'id'=>'main']);
        DB::table('members')->insert(['organization_id'=>$org,'user_id'=>$id,'branch_id'=>null,'role'=>'owner','active'=>1]);
    });
    $this->info('Workspace provisioned: '.$org.' / main');return 0;
})->purpose('Create a new owner and workspace interactively');


Artisan::command('dn:staff {organization} {branch} {email} {name} {role}',function(){
    $org=(string)$this->argument('organization');$branch=(string)$this->argument('branch');
    $email=strtolower(trim((string)$this->argument('email')));$name=trim((string)$this->argument('name'));
    $role=(string)$this->argument('role');
    if(!in_array($role,['manager','roaster','barista','viewer'],true)||!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($email)>254||$name===''||mb_strlen($name)>200){
        $this->error('Invalid staff details');return 1;
    }
    $password=$this->secret('Password (12–72 bytes)');$confirm=$this->secret('Confirm password');
    if(!is_string($password)||strlen($password)<12||strlen($password)>72||$password!==$confirm){
        $this->error('Invalid password or confirmation');return 1;
    }
    if(User::where('email',$email)->exists()){$this->error('Account exists; no changes made');return 1;}
    if(!DB::table('branches')->where('organization_id',$org)->where('id',$branch)->exists()){$this->error('Branch not found');return 1;}
    $id=(string)Str::uuid();
    $connection=DB::connection();ServiceTransaction::begin($connection,true,$org);
    try{
        if(!DB::table('branches')->where('organization_id',$org)->where('id',$branch)->exists())throw new RuntimeException('Branch not found');
        User::create(['id'=>$id,'email'=>$email,'name'=>$name,'password'=>Hash::make($password)]);
        DB::table('members')->insert(['organization_id'=>$org,'user_id'=>$id,'branch_id'=>$branch,'role'=>$role,'active'=>1]);
        DB::table('workspace_audit')->insert(['organization_id'=>$org,'actor_id'=>'local-console','action'=>'member.provision','details'=>json_encode(['user_id'=>$id,'branch_id'=>$branch,'role'=>$role],JSON_THROW_ON_ERROR),'created_at'=>now('UTC')]);
        ServiceTransaction::commit($connection);
    }catch(Throwable $e){ServiceTransaction::rollback($connection);throw $e;}
    $this->info('Staff provisioned: '.$id);return 0;
})->purpose('Provision a new staff account locally without changing existing users');


Artisan::command('dn:transfer-sqlite {backup} {--apply : Copy into empty offline destination}',function(){
    if(!config('danehnegar.experimental_mysql')){$this->error('Experimental MySQL opt-in required');return 1;}
    try{
        $r=\DanehNegar\Domain\SqliteTransfer::run((string)$this->argument('backup'),DB::connection()->getPdo(),!$this->option('apply'));
        $this->line(json_encode($r,JSON_THROW_ON_ERROR|JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));
        return 0;
    }catch(Throwable $e){
        // Do not expose SQL bindings (password hashes or private receipt contents).
        $this->error($e instanceof \PDOException?'Database rejected transfer; destination transaction rolled back.':$e->getMessage());
        return 1;
    }
})->purpose('Verify or transfer a consistent offline SQLite backup into a fresh MySQL/MariaDB database');


// Exclude both conventional public path and split-root cPanel layout.
function dnPrivateBackupPath(string $path):string{
    return \DanehNegar\Domain\InstanceBackup::privatePath($path,[public_path(),dirname(base_path(),3).'/public_html']);
}
Artisan::command('dn:backup-key {file}',function(){
    try{\DanehNegar\Domain\InstanceBackup::writeFile(dnPrivateBackupPath((string)$this->argument('file')),random_bytes(32));$this->info('Random backup key created. Store separately from backup.');return 0;}
    catch(Throwable $e){$this->error('Key creation failed; existing files are not overwritten.');return 1;}
});
Artisan::command('dn:backup {file} {--key-file=}',function(){
    try{
        $key=\DanehNegar\Domain\InstanceBackup::readFile(dnPrivateBackupPath((string)$this->option('key-file')),32);
        $blob=\DanehNegar\Domain\InstanceBackup::snapshot(DB::connection()->getPdo(),$key);
        \DanehNegar\Domain\InstanceBackup::writeFile(dnPrivateBackupPath((string)$this->argument('file')),$blob);
        $this->info('Encrypted backup created.');return 0;
    }catch(Throwable $e){$this->error('Backup failed. Check private paths, schema and size limits.');return 1;}
});
Artisan::command('dn:restore {file} {--key-file=} {--offline : Confirm destination is isolated} {--apply : Commit verified restore}',function(){
    if(!$this->option('offline')){$this->error('Offline empty destination required.');return 1;}
    try{
        $key=\DanehNegar\Domain\InstanceBackup::readFile(dnPrivateBackupPath((string)$this->option('key-file')),32);
        $blob=\DanehNegar\Domain\InstanceBackup::readFile(dnPrivateBackupPath((string)$this->argument('file')));
        $r=\DanehNegar\Domain\InstanceBackup::restore(DB::connection()->getPdo(),$blob,$key,(bool)$this->option('apply'));
        $this->line(json_encode($r,JSON_THROW_ON_ERROR|JSON_PRETTY_PRINT));return 0;
    }catch(Throwable $e){$this->error('Restore rejected. Verify key, schema, empty destination and transaction outcome.');return 1;}
});
