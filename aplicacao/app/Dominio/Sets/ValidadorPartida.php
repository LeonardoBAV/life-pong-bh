<?php

declare(strict_types=1);

namespace App\Dominio\Sets;

use App\Dominio\RegraDeJogo;

final class ValidadorPartida
{
    public function __construct(
        private readonly ValidadorSet $sets = new ValidadorSet,
    ) {}

    /**
     * @param  list<array{pontos_a: int, pontos_b: int}>  $sets
     */
    public function validar(array $sets): ResultadoPartida
    {
        if ($sets === []) {
            throw new RegraDeJogo('A partida precisa dos sets jogados.');
        }

        if (count($sets) > 5) {
            throw new RegraDeJogo('A partida é melhor de 5.');
        }

        $setsA = 0;
        $setsB = 0;

        foreach ($sets as $indice => $set) {
            if ($setsA >= 3 || $setsB >= 3) {
                throw new RegraDeJogo('Não se grava set depois que a partida já acabou.');
            }

            $this->sets->validar($set['pontos_a'], $set['pontos_b']);

            if ($this->sets->vencedor($set['pontos_a'], $set['pontos_b']) === 'a') {
                $setsA++;
            } else {
                $setsB++;
            }

            if (($setsA >= 3 || $setsB >= 3) && $indice < count($sets) - 1) {
                throw new RegraDeJogo('Não se grava set depois que a partida já acabou.');
            }
        }

        $maior = max($setsA, $setsB);

        if ($maior < 3) {
            throw new RegraDeJogo('A partida só encerra quando um atleta vence 3 sets.');
        }

        return new ResultadoPartida(
            vencedor: $setsA > $setsB ? 'a' : 'b',
            setsA: $setsA,
            setsB: $setsB,
        );
    }
}
