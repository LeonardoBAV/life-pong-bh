<?php

namespace App\Filament\Jogador\Resources\EdicaoResource\Pages;

use App\Filament\Concerns\ControlaEdicao;
use App\Filament\Jogador\Resources\EdicaoResource;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Contracts\Support\Htmlable;

class ViewEdicao extends ViewRecord
{
    use ControlaEdicao;

    protected static string $resource = EdicaoResource::class;

    protected string $view = 'filament.edicao.painel';

    public function getTitle(): string|Htmlable
    {
        return $this->getRecord()->titulo();
    }

    public function getHeading(): string|Htmlable
    {
        return $this->getTitle();
    }
}
