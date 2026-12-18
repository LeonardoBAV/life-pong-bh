<?php

declare(strict_types=1);

namespace App\Dominio\Sets;

final class ResultadoPartida
{
    public function __construct(
        public readonly string $vencedor,
        public readonly int $setsA,
        public readonly int $setsB,
    ) {}
}
