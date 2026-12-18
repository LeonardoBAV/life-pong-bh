<?php

use App\Http\Controllers\AtletaPublicoController;
use App\Http\Controllers\EdicaoPublicaController;
use App\Http\Controllers\InicioController;
use Illuminate\Support\Facades\Route;

Route::get('/', InicioController::class)->name('inicio');
Route::get('/edicoes/{edicao}', [EdicaoPublicaController::class, 'show'])->name('edicoes.show');
Route::get('/atletas/{atleta}', [AtletaPublicoController::class, 'show'])->name('atletas.show');
