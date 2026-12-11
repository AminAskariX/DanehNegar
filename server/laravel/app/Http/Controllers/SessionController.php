<?php
declare(strict_types=1);
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

final class SessionController
{
    public function token(Request $request) {
        return response()->json(['csrf_token'=>$request->session()->token(),'authenticated'=>Auth::check()])
            ->header('Cache-Control','no-store');
    }

    public function login(Request $request) {
        $data=$request->validate(['email'=>['required','email:rfc','max:254'],'password'=>['required','string','max:72']]);
        $email=strtolower(trim($data['email']));
        if(strlen($data['password'])>72 || !Auth::attempt(['email'=>$email,'password'=>$data['password']],false)){
            return $request->expectsJson()?response()->json(['message'=>'اطلاعات ورود صحیح نیست.'],422)
                :back()->withErrors(['email'=>'اطلاعات ورود صحیح نیست.'])->onlyInput('email');
        }
        $request->session()->regenerate();
        return $request->expectsJson()?response()->json(['authenticated'=>true,'csrf_token'=>$request->session()->token()])->header('Cache-Control','no-store')
            :redirect()->route('workspace');
    }

    public function logout(Request $request) {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return $request->expectsJson()?response()->json(['authenticated'=>false,'csrf_token'=>$request->session()->token()])->header('Cache-Control','no-store')
            :redirect()->route('login');
    }
}
