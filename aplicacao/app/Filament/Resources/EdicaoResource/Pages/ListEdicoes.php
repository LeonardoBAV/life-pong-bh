<?php

namespace App\Filament\Resources\EdicaoResource\Pages;

use App\Filament\Resources\EdicaoResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListEdicoes extends ListRecords
{
    protected static string $resource = EdicaoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Novo rachão'),
        ];
    }
}
