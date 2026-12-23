<?php

namespace App\Http\Controllers;

use App\Dominio\RegraDeJogo;
use App\Http\Requests\CadastroPublicoRequest;
use App\Models\Edicao;
use App\Models\Usuario;
use App\Services\CadastroAtleta;
use App\Services\CicloEdicao;
use Filament\Facades\Filament;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AcessoController extends Controller
{
    public function login(Request $request, CicloEdicao $ciclo, InscricaoPublicaController $inscricoes): RedirectResponse
    {
        if ($request->user() instanceof Usuario) {
            return $this->depoisDoAcesso($request, $ciclo, $inscricoes, $request->user());
        }

        return redirect()->to(Filament::getPanel('jogador')->getLoginUrl());
    }

    public function cadastro(Request $request, CicloEdicao $ciclo, InscricaoPublicaController $inscricoes): View|RedirectResponse
    {
        if ($request->user() instanceof Usuario) {
            return $this->depoisDoAcesso($request, $ciclo, $inscricoes, $request->user());
        }

        return view('publico.cadastro', [
            'edicao' => $this->edicaoPendente($request),
        ]);
    }

    public function registrar(CadastroPublicoRequest $request, CadastroAtleta $cadastro, CicloEdicao $ciclo, InscricaoPublicaController $inscricoes): RedirectResponse
    {
        try {
            $atleta = $cadastro->criar($request->safe()->only([
                'nome',
                'email',
                'apelido',
                'telefone',
                'password',
            ]));
        } catch (RegraDeJogo $excecao) {
            throw ValidationException::withMessages([
                'email' => $excecao->getMessage(),
            ]);
        }

        $usuario = $atleta->usuario()->firstOrFail();

        Auth::login($usuario);
        $request->session()->regenerate();

        return $this->depoisDoAcesso($request, $ciclo, $inscricoes, $usuario);
    }

    private function depoisDoAcesso(Request $request, CicloEdicao $ciclo, InscricaoPublicaController $inscricoes, Usuario $usuario): RedirectResponse
    {
        $edicaoId = $request->session()->pull('inscricao_edicao_id');

        if (! $edicaoId) {
            return $this->painelDoJogador($usuario);
        }

        $edicao = Edicao::query()->find($edicaoId);

        if ($edicao === null) {
            return $this->painelDoJogador($usuario);
        }

        return $inscricoes->inscrever($request, $edicao, $ciclo, $usuario);
    }

    private function painelDoJogador(Usuario $usuario): RedirectResponse
    {
        if ($usuario->canAccessPanel(Filament::getPanel('jogador'))) {
            return redirect()->intended(Filament::getPanel('jogador')->getUrl());
        }

        return redirect()->intended(route('inicio'));
    }

    private function edicaoPendente(Request $request): ?Edicao
    {
        $edicaoId = $request->session()->get('inscricao_edicao_id');

        if (! $edicaoId) {
            return null;
        }

        return Edicao::query()->find($edicaoId);
    }
}
