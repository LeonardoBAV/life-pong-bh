<?php

declare(strict_types=1);

namespace App\Dominio\Grupos;

final class JogoGrupo
{
    public function __construct(
        public readonly int $atletaA,
        public readonly int $atletaB,
        public readonly ?int $vencedor,
        public readonly bool $wo,
        public readonly int $setsA = 0,
        public readonly int $setsB = 0,
        public readonly int $pontosA = 0,
        public readonly int $pontosB = 0,
    ) {}
}
