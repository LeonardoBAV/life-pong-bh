<?php

namespace App\Filament\Resources\UsuarioResource\Pages;

use App\Filament\Concerns\LigaAtletaAoUsuario;
use App\Filament\Resources\UsuarioResource;
use Filament\Resources\Pages\CreateRecord;

class CreateUsuario extends CreateRecord
{
    use LigaAtletaAoUsuario;

    protected static string $resource = UsuarioResource::class;
}
