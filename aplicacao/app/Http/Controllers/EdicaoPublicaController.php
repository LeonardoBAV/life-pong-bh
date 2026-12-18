<?php

namespace App\Http\Controllers;

use App\Models\Edicao;
use App\Services\MontadorPainel;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class EdicaoPublicaController extends Controller
{
    public function show(Request $request, Edicao $edicao, MontadorPainel $montador): View
    {
        $aba = $request->string('aba')->toString();

        if (! in_array($aba, ['inscricoes', 'grupos', 'draw'], true)) {
            $aba = 'inscricoes';
        }

        $painel = $montador->montar($edicao, false);

        return view('publico.edicao', [
            'edicao' => $edicao,
            'painel' => $painel,
            'draw' => $painel['draw'],
            'aba' => $aba,
        ]);
    }
}
