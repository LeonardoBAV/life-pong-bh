<?php

declare(strict_types=1);

namespace App\Dominio\Ranking;

final class PontuacaoRanking
{
    public function __construct(
        public readonly int $atletaId,
        public readonly string $nome,
        public readonly string $data,
        public readonly int $pontos,
        public readonly int $edicaoId,
        public readonly int $edicaoNumero = 0,
        public readonly ?string $colocacao = null,
        public readonly ?string $categoria = null,
    ) {}
}
