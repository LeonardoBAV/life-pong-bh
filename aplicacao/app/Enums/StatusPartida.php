<?php

declare(strict_types=1);

namespace App\Enums;

enum StatusPartida: string
{
    case Pendente = 'pendente';
    case Encerrada = 'encerrada';
    case Wo = 'wo';
    case Bye = 'bye';

    public function label(): string
    {
        return match ($this) {
            self::Pendente => 'Pendente',
            self::Encerrada => 'Encerrada',
            self::Wo => 'WO',
            self::Bye => 'Folga',
        };
    }
}
