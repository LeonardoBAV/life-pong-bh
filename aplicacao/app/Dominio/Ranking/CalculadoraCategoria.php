<?php

declare(strict_types=1);

namespace App\Dominio\Ranking;

use App\Dominio\RegraDeJogo;

final class CalculadoraCategoria
{
    public function peloNumero(int $confirmados): string
    {
        return match (true) {
            $confirmados >= 16 => 'smash',
            $confirmados >= 12 => 'champions',
            $confirmados >= 8 => 'star_contender',
            $confirmados >= 4 => 'contender',
            default => throw new RegraDeJogo('Menos de 4 confirmados não definem categoria.'),
        };
    }

    public function nome(string $categoria): string
    {
        return match ($categoria) {
            'contender' => 'Rachão Contender',
            'star_contender' => 'Rachão Star Contender',
            'champions' => 'Rachão Champions',
            'smash' => 'Rachão Smash',
            default => $categoria,
        };
    }
}
