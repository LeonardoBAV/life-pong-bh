<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['partida_id', 'numero', 'pontos_a', 'pontos_b'])]
class SetPlacar extends Model
{
    protected $table = 'set_placares';

    public function partida(): BelongsTo
    {
        return $this->belongsTo(Partida::class);
    }
}
