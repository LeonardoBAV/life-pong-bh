<?php

declare(strict_types=1);

namespace App\Enums;

enum StatusEdicao: string
{
    case Rascunho = 'rascunho';
    case InscricoesAbertas = 'inscricoes_abertas';
    case InscricoesFechadas = 'inscricoes_fechadas';
    case GruposDefinidos = 'grupos_definidos';
    case FaseGrupos = 'fase_grupos';
    case MataMata = 'mata_mata';
    case Encerrada = 'encerrada';
    case Cancelada = 'cancelada';

    public function label(): string
    {
        return match ($this) {
            self::Rascunho => 'Rascunho',
            self::InscricoesAbertas => 'Inscrições abertas',
            self::InscricoesFechadas => 'Inscrições fechadas',
            self::GruposDefinidos => 'Grupos definidos',
            self::FaseGrupos => 'Fase de grupos',
            self::MataMata => 'Mata-mata',
            self::Encerrada => 'Encerrada',
            self::Cancelada => 'Cancelada',
        };
    }
}
