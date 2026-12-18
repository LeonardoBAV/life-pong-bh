<?php

namespace App\Filament\Resources\AtletaResource\Pages;

use App\Filament\Resources\AtletaResource;
use App\Services\CicloEdicao;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewAtleta extends ViewRecord
{
    protected static string $resource = AtletaResource::class;

    protected string $view = 'filament.historico';

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make()->label('Editar'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        return [
            'nome' => $this->getRecord()->nomeExibicao(),
            'historico' => app(CicloEdicao::class)->historico($this->getRecord()),
        ];
    }
}
