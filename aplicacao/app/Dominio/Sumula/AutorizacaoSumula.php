<?php

declare(strict_types=1);

namespace App\Dominio\Sumula;

final class AutorizacaoSumula
{
    public function podeLancar(
        bool $logado,
        bool $admin,
        ?int $atletaDoUsuario,
        ?int $atletaA,
        ?int $atletaB,
        bool $edicaoEncerrada,
    ): bool {
        if (! $logado) {
            return false;
        }

        if ($edicaoEncerrada) {
            return $admin;
        }

        if ($admin) {
            return true;
        }

        if ($atletaDoUsuario === null) {
            return false;
        }

        return $atletaDoUsuario === $atletaA || $atletaDoUsuario === $atletaB;
    }
}
