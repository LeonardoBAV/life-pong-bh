<?php

declare(strict_types=1);

namespace App\Dominio\Grupos;

use App\Dominio\Razao;

final class ClassificadorGrupo
{
    /**
     * @param  list<int>  $atletas
     * @param  list<JogoGrupo>  $jogos
     * @param  array<int, int>  $desempate
     * @return list<int>
     */
    public function ordenar(array $atletas, array $jogos, array $desempate): array
    {
        $porVitorias = [];

        foreach ($atletas as $atleta) {
            $porVitorias[$this->vitorias($atleta, $jogos)][] = $atleta;
        }

        krsort($porVitorias);

        $ordem = [];

        foreach ($porVitorias as $empatados) {
            $ordem = array_merge($ordem, $this->desempatar($empatados, $jogos, $desempate));
        }

        return $ordem;
    }

    public function campanhaSets(int $atleta, array $jogos): Razao
    {
        return $this->razao($atleta, $jogos, false, null, true);
    }

    public function campanhaPontos(int $atleta, array $jogos): Razao
    {
        return $this->razao($atleta, $jogos, false, null, false);
    }

    /**
     * @param  list<int>  $empatados
     * @param  list<JogoGrupo>  $jogos
     * @param  array<int, int>  $desempate
     * @return list<int>
     */
    private function desempatar(array $empatados, array $jogos, array $desempate): array
    {
        if (count($empatados) <= 1) {
            return $empatados;
        }

        if (count($empatados) === 2) {
            $vencedor = $this->vencedorConfronto($empatados[0], $empatados[1], $jogos);

            if ($vencedor !== null) {
                $outro = $vencedor === $empatados[0] ? $empatados[1] : $empatados[0];

                return [$vencedor, $outro];
            }

            return $this->ordenarPor($empatados, [
                fn (int $id): Razao => $this->razao($id, $jogos, false, null, true),
                fn (int $id): Razao => $this->razao($id, $jogos, false, null, false),
                fn (int $id): int => $desempate[$id] ?? 0,
            ]);
        }

        return $this->ordenarPor($empatados, [
            fn (int $id): Razao => $this->razao($id, $jogos, true, $empatados, true),
            fn (int $id): Razao => $this->razao($id, $jogos, true, $empatados, false),
            fn (int $id): Razao => $this->razao($id, $jogos, false, null, true),
            fn (int $id): Razao => $this->razao($id, $jogos, false, null, false),
            fn (int $id): int => $desempate[$id] ?? 0,
        ]);
    }

    /**
     * @param  list<int>  $ids
     * @param  list<callable(int): (Razao|int)>  $criterios
     * @return list<int>
     */
    private function ordenarPor(array $ids, array $criterios): array
    {
        usort($ids, function (int $a, int $b) use ($criterios): int {
            foreach ($criterios as $criterio) {
                $valorA = $criterio($a);
                $valorB = $criterio($b);

                if ($valorA instanceof Razao && $valorB instanceof Razao) {
                    $comparacao = Razao::melhorPrimeiro($valorA, $valorB);
                } else {
                    $comparacao = $valorB <=> $valorA;
                }

                if ($comparacao !== 0) {
                    return $comparacao;
                }
            }

            return $a <=> $b;
        });

        return $ids;
    }

    /**
     * @param  list<JogoGrupo>  $jogos
     */
    private function vitorias(int $atleta, array $jogos): int
    {
        $vitorias = 0;

        foreach ($jogos as $jogo) {
            if ($jogo->vencedor === $atleta) {
                $vitorias++;
            }
        }

        return $vitorias;
    }

    /**
     * @param  list<JogoGrupo>  $jogos
     */
    private function vencedorConfronto(int $a, int $b, array $jogos): ?int
    {
        foreach ($jogos as $jogo) {
            $participantes = [$jogo->atletaA, $jogo->atletaB];

            if (! in_array($a, $participantes, true) || ! in_array($b, $participantes, true)) {
                continue;
            }

            return $jogo->vencedor;
        }

        return null;
    }

    /**
     * @param  list<JogoGrupo>  $jogos
     * @param  list<int>|null  $somente
     */
    private function razao(int $atleta, array $jogos, bool $somenteEntre, ?array $somente, bool $sets): Razao
    {
        $ganhos = 0;
        $perdidos = 0;

        foreach ($jogos as $jogo) {
            if ($jogo->vencedor === null || $jogo->wo) {
                continue;
            }

            if ($jogo->atletaA !== $atleta && $jogo->atletaB !== $atleta) {
                continue;
            }

            if ($somenteEntre && $somente !== null) {
                $adversario = $jogo->atletaA === $atleta ? $jogo->atletaB : $jogo->atletaA;

                if (! in_array($adversario, $somente, true)) {
                    continue;
                }
            }

            $aFavor = $jogo->atletaA === $atleta;
            $ganhos += $sets
                ? ($aFavor ? $jogo->setsA : $jogo->setsB)
                : ($aFavor ? $jogo->pontosA : $jogo->pontosB);
            $perdidos += $sets
                ? ($aFavor ? $jogo->setsB : $jogo->setsA)
                : ($aFavor ? $jogo->pontosB : $jogo->pontosA);
        }

        return new Razao($ganhos, $perdidos);
    }
}
