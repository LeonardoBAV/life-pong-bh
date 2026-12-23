<?php

namespace App\Models;

use App\Dominio\RegraDeJogo;
use Database\Factories\AtletaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['usuario_id', 'nome', 'apelido', 'telefone', 'ativo'])]
class Atleta extends Model
{
    /** @use HasFactory<AtletaFactory> */
    use HasFactory;

    protected $table = 'atletas';

    protected static function booted(): void
    {
        static::saving(function (Atleta $atleta): void {
            if (! $atleta->usuario_id) {
                throw new RegraDeJogo('Todo atleta precisa de um usuário.');
            }
        });
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    public function inscricoes(): HasMany
    {
        return $this->hasMany(Inscricao::class);
    }

    public function pontuacoes(): HasMany
    {
        return $this->hasMany(Pontuacao::class);
    }

    public function participouDeEvento(): bool
    {
        if ($this->inscricoes()->exists() || $this->pontuacoes()->exists()) {
            return true;
        }

        if (GrupoAtleta::query()->where('atleta_id', $this->id)->exists()) {
            return true;
        }

        return Partida::query()
            ->where(function (Builder $query): void {
                $query->where('atleta_a_id', $this->id)
                    ->orWhere('atleta_b_id', $this->id)
                    ->orWhere('vencedor_id', $this->id);
            })
            ->exists();
    }

    public function nomeExibicao(): string
    {
        if (filled($this->apelido)) {
            return $this->nome.' ('.$this->apelido.')';
        }

        return $this->nome;
    }

    public function nomeNaSumula(): string
    {
        return filled($this->apelido) ? (string) $this->apelido : $this->nome;
    }

    protected function casts(): array
    {
        return [
            'ativo' => 'boolean',
        ];
    }
}
