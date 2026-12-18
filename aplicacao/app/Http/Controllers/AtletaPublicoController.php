<?php

namespace App\Http\Controllers;

use App\Models\Atleta;
use App\Models\Edicao;
use App\Services\CicloEdicao;
use Illuminate\Contracts\View\View;

class AtletaPublicoController extends Controller
{
    public function show(Atleta $atleta, CicloEdicao $ciclo): View
    {
        return view('publico.atleta', [
            'atleta' => $atleta,
            'nome' => $atleta->nomeExibicao(),
            'historico' => $ciclo->historico($atleta),
            'edicaoIds' => Edicao::query()->pluck('id', 'numero'),
        ]);
    }
}
