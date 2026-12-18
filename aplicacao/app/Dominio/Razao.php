<?php

declare(strict_types=1);

namespace App\Dominio;

/**
 * Razão ganhos ÷ perdidos.
 * Quem não perdeu nada e ganhou algum fica na frente (razão infinita).
 * Quem não tem set ou ponto contável fica atrás de quem jogou.
 */
final class Razao
{
    public function __construct(
        public readonly int $ganhos,
        public readonly int $perdidos,
    ) {}

    public function temContagem(): bool
    {
        return ($this->ganhos + $this->perdidos) > 0;
    }

    public function infinita(): bool
    {
        return $this->temContagem() && $this->perdidos === 0;
    }

    /**
     * Positivo quando esta razão é melhor que a outra.
     */
    public function comparar(self $outra): int
    {
        if ($this->temContagem() !== $outra->temContagem()) {
            return $this->temContagem() <=> $outra->temContagem();
        }

        if (! $this->temContagem()) {
            return 0;
        }

        if ($this->infinita() !== $outra->infinita()) {
            return $this->infinita() <=> $outra->infinita();
        }

        if ($this->infinita()) {
            return 0;
        }

        return ($this->ganhos * $outra->perdidos) <=> ($outra->ganhos * $this->perdidos);
    }

    /**
     * Negativo quando $a deve vir na frente de $b.
     */
    public static function melhorPrimeiro(self $a, self $b): int
    {
        return - $a->comparar($b);
    }
}
