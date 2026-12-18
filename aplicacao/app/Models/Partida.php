<?php

namespace App\Models;

use App\Enums\FasePartida;
use App\Enums\StatusPartida;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'edicao_id', 'fase', 'grupo_id', 'rodada', 'slot',
    'atleta_a_id', 'atleta_b_id', 'vencedor_id', 'status',
    'partida_origem_a_id', 'partida_origem_b_id', 'mesa',
    'sumula_usuario_id', 'sumula_em',
])]
class Partida extends Model
{
    public function edicao(): BelongsTo
    {
        return $this->belongsTo(Edicao::class);
    }

    public function grupo(): BelongsTo
    {
        return $this->belongsTo(Grupo::class);
    }

    public function atletaA(): BelongsTo
    {
        return $this->belongsTo(Atleta::class, 'atleta_a_id');
    }

    public function atletaB(): BelongsTo
    {
        return $this->belongsTo(Atleta::class, 'atleta_b_id');
    }

    public function vencedor(): BelongsTo
    {
        return $this->belongsTo(Atleta::class, 'vencedor_id');
    }

    public function origemA(): BelongsTo
    {
        return $this->belongsTo(self::class, 'partida_origem_a_id');
    }

    public function origemB(): BelongsTo
    {
        return $this->belongsTo(self::class, 'partida_origem_b_id');
    }

    public function sumulaUsuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'sumula_usuario_id');
    }

    public function sets(): HasMany
    {
        return $this->hasMany(SetPlacar::class)->orderBy('numero');
    }

    protected function casts(): array
    {
        return [
            'fase' => FasePartida::class,
            'status' => StatusPartida::class,
            'sumula_em' => 'datetime',
        ];
    }
}
