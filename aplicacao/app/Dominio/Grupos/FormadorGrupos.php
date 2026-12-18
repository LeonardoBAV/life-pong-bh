<?php

declare(strict_types=1);

namespace App\Dominio\Grupos;

use App\Dominio\RegraDeJogo;

final class FormadorGrupos
{
    /**
     * Tamanhos dos grupos, na ordem em que recebem as letras A, B, C…
     *
     * @return list<int>
     */
    public function tamanhos(string $modelo, int $confirmados): array
    {
        if ($confirmados < 2) {
            throw new RegraDeJogo('A grade precisa de pelo menos 2 confirmados.');
        }

        $tamanhos = match ($modelo) {
            'trios_e_duplas' => $this->triosEDuplas($confirmados),
            'duplas_e_trio' => $this->duplasETrio($confirmados),
            'sobra_em_quarteto' => $this->sobraEmQuarteto($confirmados),
            default => throw new RegraDeJogo('Modelo de grupos desconhecido.'),
        };

        return $this->conferir($tamanhos, $confirmados, $modelo);
    }

    public function descrever(string $modelo, int $confirmados): string
    {
        $contagem = [];

        foreach ($this->tamanhos($modelo, $confirmados) as $tamanho) {
            $contagem[$tamanho] = ($contagem[$tamanho] ?? 0) + 1;
        }

        $nomes = [2 => 'dupla', 3 => 'trio', 4 => 'quarteto'];
        $partes = [];

        foreach ([4, 3, 2] as $tamanho) {
            $quantidade = $contagem[$tamanho] ?? 0;

            if ($quantidade === 0) {
                continue;
            }

            $nome = $nomes[$tamanho];

            if ($quantidade > 1) {
                $nome = match ($tamanho) {
                    2 => 'duplas',
                    3 => 'trios',
                    4 => 'quartetos',
                };
            }

            $partes[] = $quantidade.' '.$nome;
        }

        return implode(' e ', $partes);
    }

    /**
     * @return list<int>
     */
    private function triosEDuplas(int $n): array
    {
        $trios = intdiv($n, 3);
        $resto = $n % 3;

        if ($resto === 0) {
            return array_fill(0, $trios, 3);
        }

        if ($resto === 2) {
            return array_merge(array_fill(0, $trios, 3), [2]);
        }

        if ($n < 4) {
            throw new RegraDeJogo('Sobra de 1 pessoa não forma grupo.');
        }

        return array_merge(array_fill(0, $trios - 1, 3), [2, 2]);
    }

    /**
     * @return list<int>
     */
    private function duplasETrio(int $n): array
    {
        if ($n % 2 === 0) {
            return array_fill(0, intdiv($n, 2), 2);
        }

        return array_merge([3], array_fill(0, intdiv($n - 3, 2), 2));
    }

    /**
     * @return list<int>
     */
    private function sobraEmQuarteto(int $n): array
    {
        if ($n === 2) {
            return [2];
        }

        // A spec pede "um quarteto e uma dupla" para 5 pessoas, mas 4+2 = 6.
        // Com todo mundo na grade, sem grupo de 1 e sem grupo de 5, a única
        // partição válida de 5 é um trio e uma dupla.
        if ($n === 5) {
            return [3, 2];
        }

        $resto = $n % 3;

        if ($resto === 0) {
            return array_fill(0, intdiv($n, 3), 3);
        }

        if ($resto === 1) {
            $trios = intdiv($n - 4, 3);

            return array_merge(array_fill(0, $trios, 3), [4]);
        }

        if ($n < 8) {
            throw new RegraDeJogo('Sobra de 2 pessoas ainda não forma dois quartetos.');
        }

        $trios = intdiv($n - 8, 3);

        return array_merge(array_fill(0, $trios, 3), [4, 4]);
    }

    /**
     * @param  list<int>  $tamanhos
     * @return list<int>
     */
    private function conferir(array $tamanhos, int $n, string $modelo): array
    {
        if (array_sum($tamanhos) !== $n) {
            throw new RegraDeJogo('A grade não coloca todo confirmado num grupo.');
        }

        $quartetos = count(array_filter($tamanhos, fn (int $tamanho): bool => $tamanho === 4));

        if ($quartetos > 2) {
            throw new RegraDeJogo('O modelo admite no máximo dois quartetos.');
        }

        foreach ($tamanhos as $tamanho) {
            $permitidos = $modelo === 'sobra_em_quarteto' ? [2, 3, 4] : [2, 3];

            if (! in_array($tamanho, $permitidos, true)) {
                throw new RegraDeJogo('Tamanho de grupo recusado para este modelo.');
            }
        }

        return $tamanhos;
    }
}
