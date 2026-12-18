<?php

declare(strict_types=1);

namespace App\Dominio;

use Collator;

final class OrdemRanking
{
    /**
     * Negativo quando o atleta A fica na frente de B.
     * Soma, maior pontuação individual, data mais recente, nome.
     */
    public static function comparar(
        int $somaA,
        int $maiorA,
        string $dataA,
        string $nomeA,
        int $somaB,
        int $maiorB,
        string $dataB,
        string $nomeB,
    ): int {
        if ($somaA !== $somaB) {
            return $somaB <=> $somaA;
        }

        if ($maiorA !== $maiorB) {
            return $maiorB <=> $maiorA;
        }

        if ($dataA !== $dataB) {
            return $dataB <=> $dataA;
        }

        return (new Collator('pt_BR'))->compare($nomeA, $nomeB) ?: 0;
    }
}
