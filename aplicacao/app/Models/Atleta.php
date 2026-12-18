<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['usuario_id', 'nome', 'apelido', 'telefone', 'ativo'])]
class Atleta extends Model
{
    protected $table = 'atletas';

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

    public function nomeExibicao(): string
    {
        if (filled($this->apelido)) {
            return $this->nome.' ('.$this->apelido.')';
        }

        return $this->nome;
    }

    protected function casts(): array
    {
        return [
            'ativo' => 'boolean',
        ];
    }
}
