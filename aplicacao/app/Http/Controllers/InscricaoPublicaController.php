<?php

namespace App\Http\Controllers;

use App\Dominio\RegraDeJogo;
use App\Models\Edicao;
use App\Models\Usuario;
use App\Services\CicloEdicao;
use Filament\Facades\Filament;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class InscricaoPublicaController extends Controller
{
    public function store(Request $request, Edicao $edicao, CicloEdicao $ciclo): RedirectResponse
    {
        $usuario = $request->user();

        if (! $usuario instanceof Usuario) {
            $request->session()->put('inscricao_edicao_id', $edicao->id);

            return redirect()->to(Filament::getPanel('jogador')->getLoginUrl());
        }

        return $this->inscrever($request, $edicao, $ciclo, $usuario);
    }

    public function destroy(Request $request, Edicao $edicao, CicloEdicao $ciclo): RedirectResponse
    {
        $usuario = $request->user();

        if (! $usuario instanceof Usuario) {
            return redirect()->to(Filament::getPanel('jogador')->getLoginUrl());
        }

        $atleta = $usuario->atleta;

        if ($atleta === null) {
            return redirect()
                ->route('edicoes.show', $edicao)
                ->with('erro', 'Sua conta ainda não está ligada a um atleta.');
        }

        try {
            $ciclo->cancelarInscricaoDoJogador($edicao, $atleta);
        } catch (RegraDeJogo $excecao) {
            return redirect()
                ->route('edicoes.show', $edicao)
                ->with('erro', $excecao->getMessage());
        }

        return redirect()
            ->route('edicoes.show', $edicao)
            ->with('sucesso', 'Inscrição cancelada.');
    }

    public function inscrever(Request $request, Edicao $edicao, CicloEdicao $ciclo, Usuario $usuario): RedirectResponse
    {
        $atleta = $usuario->atleta;

        if ($atleta === null) {
            return redirect()
                ->route('edicoes.show', $edicao)
                ->with('erro', 'Sua conta ainda não está ligada a um atleta.');
        }

        try {
            $inscricao = $ciclo->inscreverJogador($edicao, $atleta);
        } catch (RegraDeJogo $excecao) {
            return redirect()
                ->route('edicoes.show', $edicao)
                ->with('erro', $excecao->getMessage());
        }

        $mensagem = $inscricao->status->value === 'espera'
            ? 'A lista está cheia. Você entrou na lista de espera.'
            : 'Você está inscrito.';

        return redirect()
            ->route('edicoes.show', $edicao)
            ->with('sucesso', $mensagem);
    }
}
