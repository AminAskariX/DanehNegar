<?php
declare(strict_types=1);
namespace App\Http\Controllers;
use App\Services\WorkspaceManager;
use Illuminate\Http\Request;

final class WorkspaceAdminController
{
    private function actor(Request $r):string{return (string)$r->user()->getAuthIdentifier();}
    private function json(array $data){return response()->json($data)->header('Cache-Control','no-store');}
    public function page(Request $r,string $organization,WorkspaceManager $manager){
        $data=$manager->overview($this->actor($r),$organization);
        return response()->view('management',['data'=>$data])->header('Cache-Control','no-store');
    }
    public function show(Request $r,string $organization,WorkspaceManager $manager){
        return $this->json($manager->overview($this->actor($r),$organization));
    }
    public function rename(Request $r,string $organization,WorkspaceManager $manager){
        $data=$r->validate(['name'=>['required','string','max:200']]);
        return $this->json($manager->rename($this->actor($r),$organization,trim($data['name'])));
    }
    public function branch(Request $r,string $organization,WorkspaceManager $manager){
        $data=$r->validate(['name'=>['required','string','max:200']]);
        return $this->json($manager->createBranch($this->actor($r),$organization,trim($data['name'])));
    }
    public function member(Request $r,string $organization,string $member,WorkspaceManager $manager){
        $data=$r->validate(['branch_id'=>['required','string','regex:/\A[A-Za-z0-9_-]{1,128}\z/'],'role'=>['required','in:manager,roaster,barista,viewer'],'active'=>['required','boolean']]);
        return $this->json($manager->updateMember($this->actor($r),$organization,$member,$data['branch_id'],$data['role'],(bool)$data['active']));
    }
}
