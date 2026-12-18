<?php

namespace App\Models;

use App\Enums\StatusInscricao;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['edicao_id', 'atleta_id', 'status'])]
class Inscricao extends Model
{
    protected $table = 'inscricoes';

    public function edicao(): BelongsTo
    {
        return $this->belongsTo(Edicao::class);
    }

    public function atleta(): BelongsTo
    {
        return $this->belongsTo(Atleta::class);
    }

    protected function casts(): array
    {
        return [
            'status' => StatusInscricao::class,
        ];
    }
}
