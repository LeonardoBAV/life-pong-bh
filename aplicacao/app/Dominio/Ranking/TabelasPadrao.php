<?php

declare(strict_types=1);

namespace App\Dominio\Ranking;

final class TabelasPadrao
{
    /**
     * @return array<string, array<string, int>>
     */
    public static function todas(): array
    {
        return [
            'contender' => [
                'campeao' => 50,
                'vice' => 30,
                'semi' => 20,
                'quartas' => 10,
                'oitavas' => 5,
                'grupos' => 3,
            ],
            'star_contender' => [
                'campeao' => 100,
                'vice' => 60,
                'semi' => 40,
                'quartas' => 20,
                'oitavas' => 10,
                'grupos' => 5,
            ],
            'champions' => [
                'campeao' => 150,
                'vice' => 90,
                'semi' => 60,
                'quartas' => 30,
                'oitavas' => 15,
                'grupos' => 8,
            ],
            'smash' => [
                'campeao' => 200,
                'vice' => 120,
                'semi' => 80,
                'quartas' => 40,
                'oitavas' => 20,
                'grupos' => 10,
            ],
        ];
    }
}
