<?php

namespace App\Filament\Resources\AtletaResource\Pages;

use App\Dominio\RegraDeJogo;
use App\Filament\Resources\AtletaResource;
use App\Services\CadastroAtleta;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditAtleta extends EditRecord
{
    protected static string $resource = AtletaResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $usuario = $this->getRecord()->usuario;
        $data['email'] = $usuario?->email;
        $data['telefone'] = $usuario?->telefone ?? $data['telefone'] ?? null;

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        try {
            return app(CadastroAtleta::class)->atualizar($record, $data);
        } catch (RegraDeJogo $excecao) {
            Notification::make()->title($excecao->getMessage())->danger()->send();
            $this->halt();
        }
    }
}
