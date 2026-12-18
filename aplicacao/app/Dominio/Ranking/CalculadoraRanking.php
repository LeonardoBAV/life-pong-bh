<?php

declare(strict_types=1);

namespace App\Dominio\Ranking;

use App\Dominio\OrdemRanking;
use Carbon\Carbon;

final class CalculadoraRanking
{
    public function vigente(string $data, string $hoje, int $meses): bool
    {
        $limite = Carbon::parse($data, 'America/Sao_Paulo')->startOfDay()->addMonths($meses);
        $dia = Carbon::parse($hoje, 'America/Sao_Paulo')->startOfDay();

        return $dia->lt($limite);
    }

    /**
     * @param  list<PontuacaoRanking>  $pontuacoes
     * @return list<LinhaRanking>
     */
    public function calcular(array $pontuacoes, int $validadeMeses, int $melhores, string $hoje): array
    {
        $porAtleta = [];

        foreach ($pontuacoes as $pontuacao) {
            $porAtleta[$pontuacao->atletaId]['nome'] = $pontuacao->nome;
            $porAtleta[$pontuacao->atletaId]['itens'][] = $pontuacao;
        }

        $linhas = [];

        foreach ($porAtleta as $atletaId => $dados) {
            $validas = [];
            $expiradas = [];

            foreach ($dados['itens'] as $pontuacao) {
                if ($this->vigente($pontuacao->data, $hoje, $validadeMeses)) {
                    $validas[] = $pontuacao;
                } else {
                    $expiradas[] = $pontuacao;
                }
            }

            if ($validas === []) {
                continue;
            }

            usort($validas, function (PontuacaoRanking $a, PontuacaoRanking $b): int {
                if ($a->pontos !== $b->pontos) {
                    return $b->pontos <=> $a->pontos;
                }

                if ($a->data !== $b->data) {
                    return $b->data <=> $a->data;
                }

                return $b->edicaoId <=> $a->edicaoId;
            });

            $entraram = array_slice($validas, 0, max(0, $melhores));
            $deFora = array_slice($validas, max(0, $melhores));
            $total = array_sum(array_map(fn (PontuacaoRanking $item): int => $item->pontos, $entraram));
            $maior = max(array_map(fn (PontuacaoRanking $item): int => $item->pontos, $entraram));
            $data = max(array_map(fn (PontuacaoRanking $item): string => $item->data, $entraram));

            $linhas[] = new LinhaRanking(
                atletaId: $atletaId,
                nome: $dados['nome'],
                total: $total,
                maior: $maior,
                dataMaisRecente: $data,
                entraram: $entraram,
                deFora: $deFora,
                expiradas: $expiradas,
            );
        }

        usort($linhas, function (LinhaRanking $a, LinhaRanking $b): int {
            return OrdemRanking::comparar(
                $a->total,
                $a->maior,
                $a->dataMaisRecente,
                $a->nome,
                $b->total,
                $b->maior,
                $b->dataMaisRecente,
                $b->nome,
            );
        });

        return $linhas;
    }
}
