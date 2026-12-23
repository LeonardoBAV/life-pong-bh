<?php

namespace App\Filament\Resources\UsuarioResource\Pages;

use App\Filament\Resources\UsuarioResource;
use App\Support\Telefone;
use Filament\Resources\Pages\EditRecord;

class EditUsuario extends EditRecord
{
    protected static string $resource = UsuarioResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['email'] = filled($data['email'] ?? null) ? mb_strtolower(trim((string) $data['email'])) : null;
        $data['telefone'] = Telefone::normalizar(filled($data['telefone'] ?? null) ? (string) $data['telefone'] : null);

        return $data;
    }

    protected function afterSave(): void
    {
        $usuario = $this->getRecord();
        $atleta = $usuario->atleta;

        if (! $atleta) {
            return;
        }

        $atleta->update([
            'nome' => $usuario->name,
            'telefone' => $usuario->telefone,
        ]);
    }
}
