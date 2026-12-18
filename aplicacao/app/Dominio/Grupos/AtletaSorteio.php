<?php

declare(strict_types=1);

namespace App\Dominio\Grupos;

final class AtletaSorteio
{
    public function __construct(
        public readonly int $id,
        public readonly string $nome,
        public readonly ?int $soma,
        public readonly int $maior = 0,
        public readonly ?string $dataMaisRecente = null,
    ) {}
}
