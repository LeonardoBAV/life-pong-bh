<?php

namespace App\Filament\Resources\EdicaoResource\Pages;

use App\Dominio\RegraDeJogo;
use App\Filament\Resources\EdicaoResource;
use App\Services\CicloEdicao;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateEdicao extends CreateRecord
{
    protected static string $resource = EdicaoResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        try {
            return app(CicloEdicao::class)->criar($data);
        } catch (RegraDeJogo $excecao) {
            Notification::make()->title($excecao->getMessage())->danger()->send();
            $this->halt();
        }
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}
