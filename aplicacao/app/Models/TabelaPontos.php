<?php

namespace App\Models;

use App\Enums\Categoria;
use App\Enums\Colocacao;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['rachao_id', 'categoria', 'campeao', 'vice', 'semi', 'quartas', 'oitavas', 'grupos'])]
class TabelaPontos extends Model
{
    protected $table = 'tabelas_pontos';

    public function rachao(): BelongsTo
    {
        return $this->belongsTo(Rachao::class);
    }

    public function pontos(Colocacao|string $colocacao): int
    {
        $coluna = $colocacao instanceof Colocacao ? $colocacao->value : $colocacao;

        return (int) $this->{$coluna};
    }

    protected function casts(): array
    {
        return [
            'categoria' => Categoria::class,
        ];
    }
}
