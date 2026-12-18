<?php

declare(strict_types=1);

namespace App\Enums;

enum ModeloGrupos: string
{
    case TriosEDuplas = 'trios_e_duplas';
    case DuplasETrio = 'duplas_e_trio';
    case SobraEmQuarteto = 'sobra_em_quarteto';

    public function label(): string
    {
        return match ($this) {
            self::TriosEDuplas => 'Trios e duplas',
            self::DuplasETrio => 'Duplas e um trio',
            self::SobraEmQuarteto => 'Sobra em quarteto',
        };
    }
}
