<?php

declare(strict_types=1);

namespace App\Enums;

enum Colocacao: string
{
    case Campeao = 'campeao';
    case Vice = 'vice';
    case Semi = 'semi';
    case Quartas = 'quartas';
    case Oitavas = 'oitavas';
    case Grupos = 'grupos';

    public function label(): string
    {
        return match ($this) {
            self::Campeao => 'Campeão',
            self::Vice => 'Vice',
            self::Semi => 'Semifinal',
            self::Quartas => 'Quartas',
            self::Oitavas => 'Oitavas',
            self::Grupos => 'Fase de grupos',
        };
    }
}
