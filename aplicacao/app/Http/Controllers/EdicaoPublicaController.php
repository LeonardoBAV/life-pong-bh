<?php

namespace App\Http\Controllers;

use App\Enums\StatusInscricao;
use App\Models\Edicao;
use App\Models\Usuario;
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
        $usuario = $request->user();
        $inscricao = null;

        if ($usuario instanceof Usuario && $usuario->atleta) {
            $inscricao = $edicao->inscricoes()
                ->where('atleta_id', $usuario->atleta->id)
                ->first();
        }

        return view('publico.edicao', [
            'edicao' => $edicao,
            'painel' => $painel,
            'draw' => $painel['draw'],
            'aba' => $aba,
            'autenticado' => $usuario instanceof Usuario,
            'temAtleta' => $usuario instanceof Usuario && $usuario->atleta !== null,
            'inscricaoStatus' => $inscricao?->status,
            'inscrito' => $inscricao?->status === StatusInscricao::Confirmado,
            'naEspera' => $inscricao?->status === StatusInscricao::Espera,
        ]);
    }
}
