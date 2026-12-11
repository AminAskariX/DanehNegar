<?php
declare(strict_types=1);
use App\Http\Controllers\SessionController;
use App\Http\Controllers\InventoryController;
use Illuminate\Support\Facades\Route;

Route::get('/', static fn()=>view('welcome'))->name('home');
Route::get('/login',static fn()=>view('login'))->name('login');
Route::get('/session',[SessionController::class,'token'])->middleware('throttle:60,1');
Route::post('/login',[SessionController::class,'login'])->middleware(['guest','throttle:5,1']);
Route::middleware(['auth','throttle:120,1'])->group(function(){
    Route::post('/logout',[SessionController::class,'logout'])->name('logout');
    Route::get('/workspace',static fn()=>response()->view('workspace')->header('Cache-Control','no-store'))->name('workspace');
    Route::get('/api/v1/workspaces',[InventoryController::class,'workspaces']);
    Route::prefix('/api/v1/workspaces/{organization}/{branch}')->where(['organization'=>'[A-Za-z0-9_-]{1,128}','branch'=>'[A-Za-z0-9_-]{1,128}'])->group(function(){
        Route::get('/lots',[InventoryController::class,'lots']);
        Route::post('/operations',[InventoryController::class,'execute']);
    });
});
