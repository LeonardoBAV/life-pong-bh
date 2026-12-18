<?php

declare(strict_types=1);

namespace App\Dominio\Ranking;

final class LinhaRanking
{
    /**
     * @param  list<PontuacaoRanking>  $entraram
     * @param  list<PontuacaoRanking>  $deFora
     * @param  list<PontuacaoRanking>  $expiradas
     */
    public function __construct(
        public readonly int $atletaId,
        public readonly string $nome,
        public readonly int $total,
        public readonly int $maior,
        public readonly string $dataMaisRecente,
        public readonly array $entraram,
        public readonly array $deFora,
        public readonly array $expiradas,
    ) {}
}
