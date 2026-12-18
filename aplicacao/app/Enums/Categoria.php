<?php

declare(strict_types=1);

namespace App\Enums;

enum Categoria: string
{
    case Contender = 'contender';
    case StarContender = 'star_contender';
    case Champions = 'champions';
    case Smash = 'smash';

    public function label(): string
    {
        return match ($this) {
            self::Contender => 'Rachão Contender',
            self::StarContender => 'Rachão Star Contender',
            self::Champions => 'Rachão Champions',
            self::Smash => 'Rachão Smash',
        };
    }
}
