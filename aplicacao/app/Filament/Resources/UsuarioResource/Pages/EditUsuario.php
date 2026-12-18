<?php

namespace App\Filament\Resources\UsuarioResource\Pages;

use App\Filament\Concerns\LigaAtletaAoUsuario;
use App\Filament\Resources\UsuarioResource;
use Filament\Resources\Pages\EditRecord;

class EditUsuario extends EditRecord
{
    use LigaAtletaAoUsuario;

    protected static string $resource = UsuarioResource::class;
}
