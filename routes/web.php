<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Reception\TicketPrintController;
use App\Http\Controllers\Tv\TvController;
use App\Livewire\Professional\Workstation;
use App\Livewire\Reception\Desk;
use Illuminate\Support\Facades\Route;

/*
| Acesso
*/
Route::get('/', fn () => auth()->check() ? redirect(auth()->user()->homeUrl()) : redirect()->route('login'));
Route::get('/login', [LoginController::class, 'show'])->name('login');
Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:20,1');
Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

/*
| Recepção e profissional (telas de uso diário)
*/
Route::middleware('auth')->group(function () {
    Route::get('/recepcao', Desk::class)
        ->middleware('role:recepcao,coordenador,gestor')
        ->name('reception.desk');

    Route::get('/recepcao/senha/{ticket}/imprimir', TicketPrintController::class)
        ->middleware('role:recepcao,coordenador,gestor')
        ->name('reception.print');

    Route::get('/atendimento', Workstation::class)
        ->middleware('role:profissional,coordenador')
        ->name('professional.workstation');
});

/*
| TV da sala de espera (token de dispositivo, sem login de pessoa)
*/
Route::get('/tv', [TvController::class, 'page'])->name('tv');
