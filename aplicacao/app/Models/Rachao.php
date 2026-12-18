<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['nome', 'dia_semana', 'ranking_validade_meses', 'ranking_melhores'])]
class Rachao extends Model
{
    protected $table = 'rachoes';

    public function edicoes(): HasMany
    {
        return $this->hasMany(Edicao::class);
    }

    public function tabelas(): HasMany
    {
        return $this->hasMany(TabelaPontos::class);
    }

    public static function atual(): self
    {
        return self::query()->firstOrFail();
    }
}
