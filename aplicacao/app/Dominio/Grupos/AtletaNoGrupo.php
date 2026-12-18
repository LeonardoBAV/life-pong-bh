<?php

declare(strict_types=1);

namespace App\Dominio\Grupos;

final class AtletaNoGrupo
{
    public function __construct(
        public readonly int $atletaId,
        public readonly ?int $pote,
        public readonly ?int $posicaoRanking,
        public readonly int $desempate,
    ) {}
}
