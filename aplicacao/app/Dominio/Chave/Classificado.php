<?php

declare(strict_types=1);

namespace App\Dominio\Chave;

final class Classificado
{
    public function __construct(
        public readonly string $grupo,
        public readonly int $posicao,
        public readonly int $atletaId,
        public readonly int $setsGanhos,
        public readonly int $setsPerdidos,
        public readonly int $pontosGanhos,
        public readonly int $pontosPerdidos,
        public readonly int $desempate,
    ) {}

    public function chave(): string
    {
        return $this->grupo.$this->posicao;
    }
}
