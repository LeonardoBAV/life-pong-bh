<?php

namespace App\Filament\Jogador\Pages;

use App\Models\Atleta;
use App\Services\CicloEdicao;
use Filament\Pages\Page;

class PerfilAtleta extends Page
{
    protected static ?string $slug = 'atletas/{atleta}';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.historico';

    public Atleta $atleta;

    public function mount(Atleta|int|string $atleta): void
    {
        $this->atleta = $atleta instanceof Atleta
            ? $atleta
            : Atleta::query()->findOrFail($atleta);
    }

    public function getTitle(): string
    {
        return $this->atleta->nomeExibicao();
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        return [
            'nome' => $this->atleta->nomeExibicao(),
            'historico' => app(CicloEdicao::class)->historico($this->atleta),
        ];
    }
}
