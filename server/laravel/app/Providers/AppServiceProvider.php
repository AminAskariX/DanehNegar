<?php
declare(strict_types=1);
namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

final class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}
    public function boot(): void
    {
        RateLimiter::for('dn-session',fn(Request $r)=>Limit::perMinute(60)->by('session:'.$r->ip()));
        RateLimiter::for('dn-login',function(Request $r){
            $email=$r->input('email');
            $email=is_string($email)?strtolower(trim(substr($email,0,254))):'invalid';
            return [
                Limit::perMinute(5)->by('login-account:'.hash('sha256',$email.'|'.$r->ip())),
                Limit::perMinute(30)->by('login-ip:'.$r->ip()),
            ];
        });
        RateLimiter::for('dn-workspace',fn(Request $r)=>Limit::perMinute(120)->by('workspace:'.($r->user()?->getAuthIdentifier()??$r->ip())));
    }
}
