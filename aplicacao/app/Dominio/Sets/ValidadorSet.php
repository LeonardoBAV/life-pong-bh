<?php

declare(strict_types=1);

namespace App\Dominio\Sets;

use App\Dominio\RegraDeJogo;

final class ValidadorSet
{
    public function valido(int $pontosA, int $pontosB): bool
    {
        if ($pontosA < 0 || $pontosB < 0 || $pontosA === $pontosB) {
            return false;
        }

        $maior = max($pontosA, $pontosB);
        $menor = min($pontosA, $pontosB);

        if ($maior < 11) {
            return false;
        }

        if ($maior === 11) {
            return $menor <= 9;
        }

        return ($maior - $menor) === 2 && $menor >= 10;
    }

    public function validar(int $pontosA, int $pontosB): void
    {
        if (! $this->valido($pontosA, $pontosB)) {
            throw new RegraDeJogo("Set inválido: {$pontosA}–{$pontosB}.");
        }
    }

    public function vencedor(int $pontosA, int $pontosB): string
    {
        $this->validar($pontosA, $pontosB);

        return $pontosA > $pontosB ? 'a' : 'b';
    }
}
