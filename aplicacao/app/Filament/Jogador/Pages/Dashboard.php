<?php

namespace App\Filament\Jogador\Pages;

use App\Dominio\RegraDeJogo;
use App\Enums\StatusEdicao;
use App\Enums\StatusInscricao;
use App\Filament\Concerns\ControlaEdicao;
use App\Filament\Jogador\Resources\EdicaoResource;
use App\Models\Edicao;
use App\Models\Inscricao;
use App\Models\Usuario;
use App\Services\CicloEdicao;
use App\Services\MontadorPainel;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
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

    public function cancelarInscricaoAction(): Action
    {
        return Action::make('cancelarInscricao')
            ->label('Cancelar inscrição')
            ->color('danger')
            ->requiresConfirmation()
            ->modalHeading('Cancelar inscrição')
            ->modalDescription('Você sai desta edição. Se houver alguém na espera, a vaga passa para a próxima pessoa.')
            ->modalSubmitActionLabel('Sim, cancelar')
            ->modalCancelActionLabel('Voltar')
            ->action(function (array $arguments): void {
                $usuario = Auth::user();
                $atleta = $usuario instanceof Usuario ? $usuario->atleta : null;
                $edicao = Edicao::query()->find($arguments['edicao'] ?? null);

                if ($atleta === null || $edicao === null) {
                    Notification::make()->title('Não foi possível cancelar a inscrição.')->danger()->send();

                    return;
                }

                try {
                    app(CicloEdicao::class)->cancelarInscricaoDoJogador($edicao, $atleta);
                    Notification::make()->title('Inscrição cancelada')->success()->send();
                } catch (RegraDeJogo $excecao) {
                    Notification::make()->title($excecao->getMessage())->danger()->send();
                }
            });
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $usuario = Auth::user();
        $atletaId = $usuario instanceof Usuario ? $usuario->atleta?->id : null;

        $dados = [
            'edicao' => null,
            'painel' => null,
            'jogos' => [],
            'inscrito' => false,
            'naEspera' => false,
            'temAtleta' => $atletaId !== null,
            'lancaSumula' => false,
            'urlEdicao' => null,
            'inscricoesAbertas' => $this->inscricoesAbertasDoAtleta($atletaId),
        ];

        if ($this->edicaoId === null) {
            return $dados;
        }

        $edicao = $this->getRecord();
        $inscricao = $atletaId === null
            ? null
            : $edicao->inscricoes()->where('atleta_id', $atletaId)->first();
        $inscrito = $inscricao?->status === StatusInscricao::Confirmado;
        $naEspera = $inscricao?->status === StatusInscricao::Espera;

        return [
            ...$dados,
            'edicao' => $edicao,
            'painel' => [
                'status' => $edicao->status->label(),
                'modelo' => $edicao->modelo_grupos->label(),
                'confirmados' => $edicao->inscricoes()->where('status', StatusInscricao::Confirmado)->count(),
                'local' => $edicao->local,
            ],
            'jogos' => $inscrito ? app(MontadorPainel::class)->sumulasDoAtleta($edicao, $atletaId) : [],
            'inscrito' => $inscrito,
            'naEspera' => $naEspera,
            'lancaSumula' => in_array($edicao->status->value, ['fase_grupos', 'mata_mata', 'encerrada'], true),
            'urlEdicao' => EdicaoResource::getUrl('view', ['record' => $edicao], panel: 'jogador'),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function inscricoesAbertasDoAtleta(?int $atletaId): array
    {
        if ($atletaId === null) {
            return [];
        }

        return Inscricao::query()
            ->with('edicao')
            ->where('atleta_id', $atletaId)
            ->whereIn('status', [StatusInscricao::Confirmado, StatusInscricao::Espera])
            ->whereHas('edicao', fn ($query) => $query->where('status', StatusEdicao::InscricoesAbertas))
            ->orderBy('id')
            ->get()
            ->map(fn (Inscricao $inscricao): array => [
                'edicaoId' => $inscricao->edicao_id,
                'titulo' => $inscricao->edicao->titulo(),
                'status' => $inscricao->status->label(),
                'espera' => $inscricao->status === StatusInscricao::Espera,
                'urlPublica' => route('edicoes.show', $inscricao->edicao),
            ])
            ->all();
    }
}
