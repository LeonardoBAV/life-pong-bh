<?php

namespace App\Filament\Jogador\Pages;

use App\Enums\StatusInscricao;
use App\Filament\Concerns\ControlaEdicao;
use App\Filament\Jogador\Resources\EdicaoResource;
use App\Models\Edicao;
use App\Models\Usuario;
use App\Services\MontadorPainel;
use Filament\Pages\Dashboard as DashboardBase;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;

class Dashboard extends DashboardBase
{
    use ControlaEdicao;

    protected static ?string $title = 'Súmulas de hoje';

    protected static ?string $navigationLabel = 'Início';

    protected string $view = 'filament.jogador.pages.dashboard';

    public ?int $edicaoId = null;

    public function mount(): void
    {
        $this->edicaoId = Edicao::doDia()?->id;
    }

    public function getRecord(): Edicao
    {
        return Edicao::query()->findOrFail($this->edicaoId);
    }

    public function getHeading(): string|Htmlable
    {
        if ($this->edicaoId === null) {
            return 'Súmulas de hoje';
        }

        return $this->getRecord()->titulo();
    }

    public function eAdmin(): bool
    {
        return false;
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        if ($this->edicaoId === null) {
            return [
                'edicao' => null,
                'painel' => null,
                'jogos' => [],
                'inscrito' => false,
                'temAtleta' => false,
                'lancaSumula' => false,
                'urlEdicao' => null,
            ];
        }

        $edicao = $this->getRecord();
        $usuario = Auth::user();
        $atletaId = $usuario instanceof Usuario ? $usuario->atleta?->id : null;
        $inscrito = $atletaId !== null && $edicao->inscricoes()
            ->where('atleta_id', $atletaId)
            ->where('status', StatusInscricao::Confirmado)
            ->exists();

        return [
            'edicao' => $edicao,
            'painel' => [
                'status' => $edicao->status->label(),
                'modelo' => $edicao->modelo_grupos->label(),
                'confirmados' => $edicao->inscricoes()->where('status', StatusInscricao::Confirmado)->count(),
                'local' => $edicao->local,
            ],
            'jogos' => $inscrito ? app(MontadorPainel::class)->sumulasDoAtleta($edicao, $atletaId) : [],
            'inscrito' => $inscrito,
            'temAtleta' => $atletaId !== null,
            'lancaSumula' => in_array($edicao->status->value, ['fase_grupos', 'mata_mata', 'encerrada'], true),
            'urlEdicao' => EdicaoResource::getUrl('view', ['record' => $edicao], panel: 'jogador'),
        ];
    }
}
