<?php

declare(strict_types=1);

namespace App\Enums;

enum FasePartida: string
{
    case Grupos = 'grupos';
    case Oitavas = 'oitavas';
    case Quartas = 'quartas';
    case Semi = 'semi';
    case Final = 'final';

    public function label(): string
    {
        return match ($this) {
            self::Grupos => 'Grupos',
            self::Oitavas => 'Oitavas',
            self::Quartas => 'Quartas',
            self::Semi => 'Semifinal',
            self::Final => 'Final',
        };
    }
}
