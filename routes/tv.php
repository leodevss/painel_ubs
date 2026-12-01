<?php

use App\Http\Controllers\Tv\TvController;
use App\Http\Middleware\AuthenticateDevice;
use Illuminate\Support\Facades\Route;

/*
| API da TV: sem sessão e sem CSRF, autenticada pelo token do dispositivo.
*/
Route::prefix('tv/api')->middleware([AuthenticateDevice::class, 'throttle:120,1'])->group(function () {
    Route::get('config', [TvController::class, 'config']);
    Route::get('calls', [TvController::class, 'calls']);
    Route::get('playlist', [TvController::class, 'playlist']);
    Route::get('speech/{call}', [TvController::class, 'speech'])->whereNumber('call');
    Route::post('heartbeat', [TvController::class, 'heartbeat']);
    Route::post('broadcasting/auth', [TvController::class, 'broadcastingAuth']);
});
