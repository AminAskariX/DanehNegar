<?php
declare(strict_types=1);
use App\Models\User;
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
