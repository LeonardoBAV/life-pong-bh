<?php

use App\Http\Controllers\AcessoController;
use App\Http\Controllers\AtletaPublicoController;
use App\Http\Controllers\EdicaoPublicaController;
use App\Http\Controllers\InicioController;
use App\Http\Controllers\InscricaoPublicaController;
use Illuminate\Support\Facades\Route;

Route::get('/', InicioController::class)->name('inicio');
Route::get('/edicoes/{edicao}', [EdicaoPublicaController::class, 'show'])->name('edicoes.show');
Route::post('/edicoes/{edicao}/inscricao', [InscricaoPublicaController::class, 'store'])->name('edicoes.inscricao.store');
Route::delete('/edicoes/{edicao}/inscricao', [InscricaoPublicaController::class, 'destroy'])
    ->middleware('auth')
    ->name('edicoes.inscricao.destroy');
Route::get('/atletas/{atleta}', [AtletaPublicoController::class, 'show'])->name('atletas.show');

Route::middleware('guest')->group(function (): void {
    Route::get('/entrar', [AcessoController::class, 'login'])->name('acesso.login');
    Route::post('/entrar', [AcessoController::class, 'autenticar'])
        ->middleware('throttle:acesso')
        ->name('acesso.autenticar');
    Route::get('/cadastrar', [AcessoController::class, 'cadastro'])->name('acesso.cadastro');
    Route::post('/cadastrar', [AcessoController::class, 'registrar'])
        ->middleware('throttle:acesso')
        ->name('acesso.registrar');
});
