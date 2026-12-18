<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['grupo_id', 'atleta_id', 'posicao', 'pote', 'posicao_ranking', 'desempate_sorteio'])]
class GrupoAtleta extends Model
{
    protected $table = 'grupo_atletas';

    public function grupo(): BelongsTo
    {
        return $this->belongsTo(Grupo::class);
    }

    public function atleta(): BelongsTo
    {
        return $this->belongsTo(Atleta::class);
    }
}
