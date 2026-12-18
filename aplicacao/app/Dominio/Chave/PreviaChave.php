<?php

declare(strict_types=1);

namespace App\Dominio\Chave;

final class PreviaChave
{
    /**
     * @param  list<string>  $quemFolga
     * @param  list<JogoChave>  $jogos
     */
    public function __construct(
        public readonly int $tamanho,
        public readonly int $folgas,
        public readonly array $quemFolga,
        public readonly bool $temSegundoContraSegundo,
        public readonly array $jogos,
    ) {}

    /**
     * @return list<JogoChave>
     */
    public function primeiraRodada(): array
    {
        return array_values(array_filter(
            $this->jogos,
            fn (JogoChave $jogo): bool => $jogo->rodada === 1,
        ));
    }
}
