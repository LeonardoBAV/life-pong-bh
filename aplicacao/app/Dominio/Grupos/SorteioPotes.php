<?php

declare(strict_types=1);

namespace App\Dominio\Grupos;

use App\Dominio\OrdemRanking;
use App\Dominio\RegraDeJogo;
use Random\Engine\Mt19937;
use Random\Randomizer;

final class SorteioPotes
{
    /**
     * @param  list<int>  $tamanhos
     * @param  list<AtletaSorteio>  $atletas
     * @return list<GrupoSorteado>
     */
    public function sortear(array $tamanhos, array $atletas, int $semente): array
    {
        if ($tamanhos === []) {
            throw new RegraDeJogo('Não há grupos para sortear.');
        }

        if (count($atletas) !== array_sum($tamanhos)) {
            throw new RegraDeJogo('A lista do sorteio não bate com a grade.');
        }

        $aleatorio = new Randomizer(new Mt19937($semente));
        $ordem = $this->ordenar($atletas, $aleatorio);
        $posicoes = $this->posicoesRanking($ordem);

        $desempates = $aleatorio->shuffleArray(range(1, count($ordem)));
        $desempatePorId = [];

        foreach ($ordem as $indice => $atleta) {
            $desempatePorId[$atleta->id] = $desempates[$indice];
        }

        $grupos = [];

        foreach (array_values($tamanhos) as $indice => $tamanho) {
            $grupos[] = [
                'letra' => chr(ord('A') + $indice),
                'tamanho' => $tamanho,
                'atletas' => [],
            ];
        }

        if (count($grupos) === 1) {
            foreach ($ordem as $atleta) {
                $grupos[0]['atletas'][] = new AtletaNoGrupo(
                    atletaId: $atleta->id,
                    pote: null,
                    posicaoRanking: $posicoes[$atleta->id],
                    desempate: $desempatePorId[$atleta->id],
                );
            }

            return $this->fechar($grupos);
        }

        $cursor = 0;

        for ($pote = 1; $pote <= 4; $pote++) {
            $receptores = [];

            foreach ($grupos as $indice => $grupo) {
                if ($grupo['tamanho'] >= $pote) {
                    $receptores[] = $indice;
                }
            }

            if ($receptores === []) {
                break;
            }

            $fatia = array_slice($ordem, $cursor, count($receptores));
            $cursor += count($receptores);
            $destinos = $aleatorio->shuffleArray($receptores);

            foreach ($fatia as $indice => $atleta) {
                $grupos[$destinos[$indice]]['atletas'][] = new AtletaNoGrupo(
                    atletaId: $atleta->id,
                    pote: $pote,
                    posicaoRanking: $posicoes[$atleta->id],
                    desempate: $desempatePorId[$atleta->id],
                );
            }
        }

        if ($cursor !== count($ordem)) {
            throw new RegraDeJogo('O sorteio não distribuiu todos os confirmados.');
        }

        return $this->fechar($grupos);
    }

    /**
     * @param  list<AtletaSorteio>  $atletas
     * @return list<AtletaSorteio>
     */
    private function ordenar(array $atletas, Randomizer $aleatorio): array
    {
        $comPontos = [];
        $semPontos = [];

        foreach ($atletas as $atleta) {
            if ($atleta->soma === null) {
                $semPontos[] = $atleta;
            } else {
                $comPontos[] = $atleta;
            }
        }

        usort($comPontos, function (AtletaSorteio $a, AtletaSorteio $b): int {
            return OrdemRanking::comparar(
                $a->soma ?? 0,
                $a->maior,
                $a->dataMaisRecente ?? '0000-00-00',
                $a->nome,
                $b->soma ?? 0,
                $b->maior,
                $b->dataMaisRecente ?? '0000-00-00',
                $b->nome,
            );
        });

        return array_merge($comPontos, $aleatorio->shuffleArray($semPontos));
    }

    /**
     * @param  list<AtletaSorteio>  $ordem
     * @return array<int, int|null>
     */
    private function posicoesRanking(array $ordem): array
    {
        $posicoes = [];
        $lugar = 0;

        foreach ($ordem as $atleta) {
            if ($atleta->soma === null) {
                $posicoes[$atleta->id] = null;

                continue;
            }

            $lugar++;
            $posicoes[$atleta->id] = $lugar;
        }

        return $posicoes;
    }

    /**
     * @param  list<array{letra: string, tamanho: int, atletas: list<AtletaNoGrupo>}>  $grupos
     * @return list<GrupoSorteado>
     */
    private function fechar(array $grupos): array
    {
        return array_map(
            fn (array $grupo): GrupoSorteado => new GrupoSorteado($grupo['letra'], $grupo['tamanho'], $grupo['atletas']),
            $grupos,
        );
    }
}
