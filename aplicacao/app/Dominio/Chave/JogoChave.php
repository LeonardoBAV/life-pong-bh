<?php

declare(strict_types=1);

namespace App\Dominio\Chave;

final class JogoChave
{
    public function __construct(
        public readonly string $fase,
        public readonly int $rodada,
        public readonly int $slot,
        public readonly ?int $atletaAId,
        public readonly ?int $atletaBId,
        public readonly ?string $rotuloA,
        public readonly ?string $rotuloB,
        public readonly bool $bye,
        public readonly ?int $vencedorId,
        public readonly ?int $slotOrigemA,
        public readonly ?int $slotOrigemB,
        public readonly bool $aguardandoA,
        public readonly bool $aguardandoB,
        public readonly bool $segundoContraSegundo,
    ) {}
}
