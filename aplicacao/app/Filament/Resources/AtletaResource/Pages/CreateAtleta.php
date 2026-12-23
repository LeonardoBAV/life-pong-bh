<?php

namespace App\Filament\Resources\AtletaResource\Pages;

use App\Dominio\RegraDeJogo;
use App\Filament\Resources\AtletaResource;
use App\Services\CadastroAtleta;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateAtleta extends CreateRecord
{
    protected static string $resource = AtletaResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        try {
            return app(CadastroAtleta::class)->criar($data);
        } catch (RegraDeJogo $excecao) {
            Notification::make()->title($excecao->getMessage())->danger()->send();
            $this->halt();
        }
    }
}
