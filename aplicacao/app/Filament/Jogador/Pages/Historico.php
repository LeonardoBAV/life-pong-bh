<?php

namespace App\Filament\Jogador\Pages;

use App\Services\CicloEdicao;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

class Historico extends Page
{
    protected static ?string $slug = 'historico';

    protected static ?string $title = 'Meu histórico';

    protected static ?string $navigationLabel = 'Meu histórico';

    protected static ?int $navigationSort = 3;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected string $view = 'filament.historico';

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $usuario = Auth::user();
        $atleta = $usuario?->atleta;

        return [
            'nome' => $atleta?->nomeExibicao(),
            'historico' => $atleta ? app(CicloEdicao::class)->historico($atleta) : null,
        ];
    }
}
