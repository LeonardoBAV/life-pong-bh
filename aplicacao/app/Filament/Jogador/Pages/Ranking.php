<?php

namespace App\Filament\Jogador\Pages;

use App\Models\Rachao;
use App\Services\CicloEdicao;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class Ranking extends Page
{
    protected static ?string $slug = 'ranking';

    protected static ?string $title = 'Ranking';

    protected static ?string $navigationLabel = 'Ranking';

    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTrophy;

    protected string $view = 'filament.ranking';

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        return [
            'linhas' => app(CicloEdicao::class)->ranking(),
            'rachao' => Rachao::atual(),
        ];
    }
}
