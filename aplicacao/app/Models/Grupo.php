<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['edicao_id', 'letra'])]
class Grupo extends Model
{
    public function edicao(): BelongsTo
    {
        return $this->belongsTo(Edicao::class);
    }

    public function atletas(): HasMany
    {
        return $this->hasMany(GrupoAtleta::class);
    }

    public function partidas(): HasMany
    {
        return $this->hasMany(Partida::class);
    }
}
