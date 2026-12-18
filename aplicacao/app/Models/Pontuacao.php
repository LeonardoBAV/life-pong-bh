<?php

namespace App\Models;

use App\Enums\Categoria;
use App\Enums\Colocacao;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['edicao_id', 'atleta_id', 'data', 'colocacao', 'categoria', 'pontos'])]
class Pontuacao extends Model
{
    protected $table = 'pontuacoes';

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
            'data' => 'date',
            'colocacao' => Colocacao::class,
            'categoria' => Categoria::class,
        ];
    }
}
