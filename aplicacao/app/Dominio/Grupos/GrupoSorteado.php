<?php

declare(strict_types=1);

namespace App\Dominio\Grupos;

final class GrupoSorteado
{
    /**
     * @param  list<AtletaNoGrupo>  $atletas
     */
    public function __construct(
        public readonly string $letra,
        public readonly int $tamanho,
        public readonly array $atletas,
    ) {}
}
