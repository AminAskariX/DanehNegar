<?php
declare(strict_types=1);
use App\Http\Controllers\SessionController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\WorkspaceAdminController;
use App\Http\Controllers\RoastProfileController;
use App\Http\Controllers\BrewSessionController;
use App\Http\Controllers\BrewRecipeController;
use App\Http\Controllers\SensoryController;
use App\Http\Controllers\WaterProfileController;
use App\Http\Controllers\CoffeePassportController;
use App\Http\Controllers\CafeController;
use Illuminate\Support\Facades\Route;

Route::get('/', static fn()=>view('welcome'))->name('home');
Route::get('/login',static fn()=>view('login'))->name('login');
Route::get('/session',[SessionController::class,'token'])->middleware('throttle:dn-session');
Route::post('/login',[SessionController::class,'login'])->middleware(['guest','throttle:dn-login']);
Route::middleware(['auth','throttle:dn-workspace'])->group(function(){
    Route::get('/studio/roast',static fn()=>\Inertia\Inertia::render('RoastStudio',['workspaceUrl'=>route('workspace'),'apiBase'=>url('/api/v1/workspaces'),'csrfToken'=>csrf_token()]))->name('studio.roast');
    Route::get('/studio/brew',static fn()=>\Inertia\Inertia::render('BrewStudio',['workspaceUrl'=>route('workspace'),'apiBase'=>url('/api/v1/workspaces'),'csrfToken'=>csrf_token(),'actorId'=>(string)auth()->id()]))->name('studio.brew');
    Route::get('/lab/sensory',static fn()=>\Inertia\Inertia::render('SensoryLab',['workspaceUrl'=>route('workspace'),'apiBase'=>url('/api/v1/workspaces'),'csrfToken'=>csrf_token()]))->name('lab.sensory');
    Route::get('/lab/water',static fn()=>\Inertia\Inertia::render('WaterLab',['workspaceUrl'=>route('workspace'),'apiBase'=>url('/api/v1/workspaces'),'csrfToken'=>csrf_token()]))->name('lab.water');
    Route::get('/passport',static fn()=>\Inertia\Inertia::render('CoffeePassport',['workspaceUrl'=>route('workspace'),'apiBase'=>url('/api/v1/workspaces'),'csrfToken'=>csrf_token()]))->name('passport');
    Route::get('/cafe',static fn()=>\Inertia\Inertia::render('CafeManager',['workspaceUrl'=>route('workspace'),'apiBase'=>url('/api/v1/workspaces'),'csrfToken'=>csrf_token()]))->name('cafe');
    Route::post('/logout',[SessionController::class,'logout'])->name('logout');
    Route::get('/workspace',static fn()=>response()->view('workspace')->header('Cache-Control','no-store'))->name('workspace');
    Route::get('/api/v1/workspaces',[InventoryController::class,'workspaces']);
    Route::get('/organizations/{organization}/manage',[WorkspaceAdminController::class,'page'])->where('organization','[A-Za-z0-9_-]{1,128}');
    Route::prefix('/api/v1/organizations/{organization}')->where(['organization'=>'[A-Za-z0-9_-]{1,128}'])->group(function(){
        Route::get('/management',[WorkspaceAdminController::class,'show']);
        Route::post('/name',[WorkspaceAdminController::class,'rename']);
        Route::post('/branches',[WorkspaceAdminController::class,'branch']);
        Route::post('/members/{member}',[WorkspaceAdminController::class,'member'])->where('member','[A-Za-z0-9_-]{1,128}');
    });
    Route::prefix('/api/v1/workspaces/{organization}/{branch}')->where(['organization'=>'[A-Za-z0-9_-]{1,128}','branch'=>'[A-Za-z0-9_-]{1,128}'])->group(function(){
        Route::get('/cafe',[CafeController::class,'index']);
        Route::post('/cafe/menu',[CafeController::class,'menu']);
        Route::post('/cafe/sales',[CafeController::class,'sale']);
        Route::get('/passports',[CoffeePassportController::class,'index']);
        Route::get('/passports/{lot}',[CoffeePassportController::class,'show'])->where('lot','[A-Za-z0-9_-]{1,128}');
        Route::post('/passports/{lot}/origin',[CoffeePassportController::class,'declare'])->where('lot','[A-Za-z0-9_-]{1,128}');
        Route::get('/water-profiles',[WaterProfileController::class,'index']);
        Route::post('/water-profiles',[WaterProfileController::class,'create']);
        Route::get('/sensory-assessments',[SensoryController::class,'index']);
        Route::post('/sensory-assessments/{batch}',[SensoryController::class,'create'])->where('batch','[A-Za-z0-9_-]{1,128}');
        Route::get('/roast-batches',[RoastProfileController::class,'index']);
        Route::get('/roast-batches/{batch}/profile',[RoastProfileController::class,'show'])->where('batch','[A-Za-z0-9_-]{1,128}');
        Route::post('/roast-batches/{batch}/profile',[RoastProfileController::class,'save'])->where('batch','[A-Za-z0-9_-]{1,128}');
        Route::get('/brew-recipes',[BrewRecipeController::class,'index']);
        Route::post('/brew-recipes/{operation}',[BrewRecipeController::class,'create'])->where('operation','[A-Za-z0-9_-]{1,128}');
        Route::get('/brew-sessions',[BrewSessionController::class,'index']);
        Route::get('/brew-sessions/{operation}',[BrewSessionController::class,'show'])->where('operation','[A-Za-z0-9_-]{1,128}');
        Route::post('/brew-sessions/{operation}',[BrewSessionController::class,'save'])->where('operation','[A-Za-z0-9_-]{1,128}');
        Route::get('/lots',[InventoryController::class,'lots']);
        Route::post('/operations',[InventoryController::class,'execute']);
        Route::get('/operations/{operation}',[InventoryController::class,'status'])->where('operation','[A-Za-z0-9_-]{1,128}');
    });
});
