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
    ) {}
}
