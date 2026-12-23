<?php

namespace App\Models;

use Database\Factories\UsuarioFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasName;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'telefone', 'password', 'admin'])]
#[Hidden(['password', 'remember_token'])]
class Usuario extends Authenticatable implements FilamentUser, HasName
{
    /** @use HasFactory<UsuarioFactory> */
    use HasFactory, Notifiable;

    protected $table = 'users';

    public function canAccessPanel(Panel $panel): bool
    {
        if ($panel->getId() === 'admin') {
            return (bool) $this->admin;
        }

        if ($panel->getId() === 'jogador') {
            return $this->atleta()->exists();
        }

        return false;
    }

    public function getFilamentName(): string
    {
        return $this->name;
    }

    public function atleta(): HasOne
    {
        return $this->hasOne(Atleta::class, 'usuario_id');
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'admin' => 'boolean',
        ];
    }
}
