<?php
declare(strict_types=1);
namespace App\Http\Middleware;
use Closure;
use DanehNegar\Domain\EditionPolicy;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnforceEdition {
    public function handle(Request $request,Closure $next):Response{
        if(!EditionPolicy::allowed($request->server->all(),base_path())){
            return response('دانه‌نگار Community فقط برای استفاده محلی و غیرتجاری است. برای مجوز تجاری با AminAskariX.ir تماس بگیرید.',403,['Cache-Control'=>'no-store','Content-Type'=>'text/plain; charset=UTF-8']);
        }
        return $next($request);
    }
}
