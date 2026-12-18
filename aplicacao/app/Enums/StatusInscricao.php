<?php

declare(strict_types=1);

namespace App\Enums;

enum StatusInscricao: string
{
    case Confirmado = 'confirmado';
    case Ausente = 'ausente';

    public function label(): string
    {
        return match ($this) {
            self::Confirmado => 'Confirmado',
            self::Ausente => 'Ausente',
        };
    }
}
