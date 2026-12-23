<?php

namespace App\Filament\Auth;

use App\Http\Controllers\InscricaoPublicaController;
use App\Models\Edicao;
use App\Models\Usuario;
use App\Services\CicloEdicao;
use Filament\Auth\Http\Responses\Contracts\LoginResponse as LoginResponseContract;
use Filament\Facades\Filament;
use Illuminate\Http\RedirectResponse;
use Livewire\Features\SupportRedirects\Redirector;

class LoginResponse implements LoginResponseContract
{
    public function __construct(
        private readonly InscricaoPublicaController $inscricoes,
        private readonly CicloEdicao $ciclo,
    ) {}

    public function toResponse($request): RedirectResponse|Redirector
    {
        if (Filament::getCurrentPanel()?->getId() !== 'jogador') {
            return redirect()->intended(Filament::getUrl());
        }

        $edicaoId = session()->pull('inscricao_edicao_id');
        $usuario = $request->user() ?? auth()->user();

        if (! $edicaoId || ! $usuario instanceof Usuario) {
            return redirect()->intended(Filament::getUrl());
        }

        $edicao = Edicao::query()->find($edicaoId);

        if ($edicao === null) {
            return redirect()->intended(Filament::getUrl());
        }

        return $this->inscricoes->inscrever($request, $edicao, $this->ciclo, $usuario);
    }
}
