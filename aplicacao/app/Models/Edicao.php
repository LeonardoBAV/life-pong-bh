<?php

namespace App\Models;

use App\Enums\Categoria;
use App\Enums\ModeloGrupos;
use App\Enums\StatusEdicao;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['rachao_id', 'numero', 'data', 'max_jogadores', 'modelo_grupos', 'categoria', 'status', 'local', 'observacao'])]
class Edicao extends Model
{
    protected $table = 'edicoes';

    public function rachao(): BelongsTo
    {
        return $this->belongsTo(Rachao::class);
    }

    public function inscricoes(): HasMany
    {
        return $this->hasMany(Inscricao::class);
    }

    public function grupos(): HasMany
    {
        return $this->hasMany(Grupo::class);
    }

    public function partidas(): HasMany
    {
        return $this->hasMany(Partida::class);
    }

    public function pontuacoes(): HasMany
    {
        return $this->hasMany(Pontuacao::class);
    }

    public function titulo(): string
    {
        return 'Edição '.$this->numero.' · '.$this->data->format('d/m/Y');
    }

    public static function doDia(?string $hoje = null): ?self
    {
        return static::query()
            ->whereDate('data', $hoje ?? now()->toDateString())
            ->where('status', '!=', StatusEdicao::Cancelada)
            ->orderByDesc('numero')
            ->orderByDesc('id')
            ->first();
    }

    protected function casts(): array
    {
        return [
            'data' => 'date',
            'max_jogadores' => 'integer',
            'modelo_grupos' => ModeloGrupos::class,
            'categoria' => Categoria::class,
            'status' => StatusEdicao::class,
        ];
    }
}
