<?php

declare(strict_types=1);

namespace App\Dominio\Chave;

use App\Dominio\Razao;
use App\Dominio\RegraDeJogo;

final class GeradorChave
{
    /**
     * @param  list<Classificado>  $classificados
     */
    public function gerar(array $classificados): PreviaChave
    {
        $porChave = [];

        foreach ($classificados as $classificado) {
            $porChave[$classificado->chave()] = $classificado;
        }

        $letras = array_values(array_unique(array_map(
            fn (Classificado $classificado): string => $classificado->grupo,
            $classificados,
        )));
        sort($letras);

        $grupos = count($letras);

        if ($grupos < 1 || $grupos > 8) {
            throw new RegraDeJogo('A chave da v1 cabe no máximo 16 classificados, de 1 a 8 grupos.');
        }

        foreach ($letras as $letra) {
            if (! isset($porChave[$letra.'1'], $porChave[$letra.'2'])) {
                throw new RegraDeJogo("O grupo {$letra} precisa do 1º e do 2º.");
            }
        }

        $total = $grupos * 2;
        $tamanho = $total <= 2 ? 2 : ($total <= 4 ? 4 : ($total <= 8 ? 8 : 16));
        $folgas = $tamanho - $total;

        $primeiros = $this->porCampanha(array_map(fn (string $letra): Classificado => $porChave[$letra.'1'], $letras));
        $segundos = $this->porCampanha(array_map(fn (string $letra): Classificado => $porChave[$letra.'2'], $letras));

        $quemFolga = [];
        $idsEmFolga = [];

        foreach ([...$primeiros, ...$segundos] as $classificado) {
            if (count($quemFolga) >= $folgas) {
                break;
            }

            $quemFolga[] = $classificado->chave();
            $idsEmFolga[$classificado->atletaId] = $classificado;
        }

        $slots = ($folgas === 0 && in_array($grupos, [1, 2, 4, 8], true))
            ? $this->slotsDoModelo($grupos, $porChave)
            : $this->slotsComFolga($porChave, $letras, $idsEmFolga, $tamanho);

        $temSegundo = false;

        foreach ($slots as $slot) {
            if ($slot['b'] instanceof Classificado && $slot['a']->posicao === 2 && $slot['b']->posicao === 2) {
                $temSegundo = true;
            }
        }

        return new PreviaChave(
            tamanho: $tamanho,
            folgas: $folgas,
            quemFolga: $quemFolga,
            temSegundoContraSegundo: $temSegundo,
            jogos: $this->arvore($slots, $tamanho),
        );
    }

    /**
     * @param  list<Classificado>  $lista
     * @return list<Classificado>
     */
    private function porCampanha(array $lista): array
    {
        usort($lista, function (Classificado $a, Classificado $b): int {
            $sets = Razao::melhorPrimeiro(
                new Razao($a->setsGanhos, $a->setsPerdidos),
                new Razao($b->setsGanhos, $b->setsPerdidos),
            );

            if ($sets !== 0) {
                return $sets;
            }

            $pontos = Razao::melhorPrimeiro(
                new Razao($a->pontosGanhos, $a->pontosPerdidos),
                new Razao($b->pontosGanhos, $b->pontosPerdidos),
            );

            if ($pontos !== 0) {
                return $pontos;
            }

            return $b->desempate <=> $a->desempate;
        });

        return $lista;
    }

    /**
     * @param  array<string, Classificado>  $porChave
     * @return list<array{a: Classificado, b: ?Classificado}>
     */
    private function slotsDoModelo(int $grupos, array $porChave): array
    {
        $modelo = match ($grupos) {
            1 => [['A1', 'A2']],
            2 => [['A1', 'B2'], ['B1', 'A2']],
            4 => [['A1', 'C2'], ['C1', 'A2'], ['B1', 'D2'], ['D1', 'B2']],
            8 => [
                ['A1', 'C2'], ['C1', 'A2'],
                ['B1', 'D2'], ['D1', 'B2'],
                ['E1', 'G2'], ['G1', 'E2'],
                ['F1', 'H2'], ['H1', 'F2'],
            ],
            default => throw new RegraDeJogo('Modelo de chave sem folga desconhecido.'),
        };

        return array_map(fn (array $par): array => [
            'a' => $porChave[$par[0]],
            'b' => $porChave[$par[1]],
        ], $modelo);
    }

    /**
     * @param  array<string, Classificado>  $porChave
     * @param  list<string>  $letras
     * @param  array<int, Classificado>  $idsEmFolga
     * @return list<array{a: Classificado, b: ?Classificado}>
     */
    private function slotsComFolga(array $porChave, array $letras, array $idsEmFolga, int $tamanho): array
    {
        $jogam1 = [];
        $jogam2 = [];

        foreach ($letras as $letra) {
            $primeiro = $porChave[$letra.'1'];
            $segundo = $porChave[$letra.'2'];

            if (! isset($idsEmFolga[$primeiro->atletaId])) {
                $jogam1[] = $primeiro;
            }

            if (! isset($idsEmFolga[$segundo->atletaId])) {
                $jogam2[] = $segundo;
            }
        }

        usort($jogam1, fn (Classificado $a, Classificado $b): int => $a->grupo <=> $b->grupo);
        usort($jogam2, fn (Classificado $a, Classificado $b): int => $a->grupo <=> $b->grupo);

        $pares = [];
        $pool = $jogam2;

        foreach ($jogam1 as $primeiro) {
            $parceiro = $this->parceiro($primeiro->grupo);
            $escolhido = null;

            if ($parceiro !== null && in_array($parceiro, $letras, true)) {
                foreach ($pool as $indice => $segundo) {
                    if ($segundo->grupo === $parceiro) {
                        $escolhido = $indice;
                        break;
                    }
                }
            }

            if ($escolhido === null) {
                foreach ($pool as $indice => $segundo) {
                    if ($segundo->grupo !== $primeiro->grupo) {
                        $escolhido = $indice;
                        break;
                    }
                }
            }

            if ($escolhido === null) {
                throw new RegraDeJogo('Não há 2º de outro grupo para a abertura.');
            }

            $segundo = $pool[$escolhido];
            unset($pool[$escolhido]);
            $pool = array_values($pool);
            $pares[] = [$primeiro, $segundo];
        }

        while (count($pool) >= 2) {
            $a = array_shift($pool);
            $escolhido = null;

            foreach ($pool as $indice => $segundo) {
                if ($segundo->grupo !== $a->grupo) {
                    $escolhido = $indice;
                    break;
                }
            }

            if ($escolhido === null) {
                throw new RegraDeJogo('Dois do mesmo grupo não se enfrentam na abertura.');
            }

            $b = $pool[$escolhido];
            array_splice($pool, $escolhido, 1);
            $pares[] = [$a, $b];
        }

        if ($pool !== []) {
            throw new RegraDeJogo('Sobrou atleta sem jogo na abertura.');
        }

        $unidades = [];

        foreach ($idsEmFolga as $classificado) {
            $unidades[] = ['a' => $classificado, 'b' => null];
        }

        foreach ($pares as [$a, $b]) {
            $unidades[] = ['a' => $a, 'b' => $b];
        }

        return $this->distribuirMetades($unidades, $porChave, $tamanho);
    }

    private function parceiro(string $letra): ?string
    {
        return [
            'A' => 'C', 'C' => 'A',
            'B' => 'D', 'D' => 'B',
            'E' => 'G', 'G' => 'E',
            'F' => 'H', 'H' => 'F',
        ][$letra] ?? null;
    }

    /**
     * @param  list<array{a: Classificado, b: ?Classificado}>  $unidades
     * @param  array<string, Classificado>  $porChave
     * @return list<array{a: Classificado, b: ?Classificado}>
     */
    private function distribuirMetades(array $unidades, array $porChave, int $tamanho): array
    {
        $porAtleta = [];

        foreach ($unidades as $indice => $unidade) {
            $porAtleta[$unidade['a']->atletaId] = $indice;

            if ($unidade['b'] instanceof Classificado) {
                $porAtleta[$unidade['b']->atletaId] = $indice;
            }
        }

        $adjacencia = array_fill(0, count($unidades), []);

        foreach ($unidades as $indice => $unidade) {
            if ($unidade['b'] !== null || $unidade['a']->posicao !== 1) {
                continue;
            }

            $segundo = $porChave[$unidade['a']->grupo.'2'];
            $outro = $porAtleta[$segundo->atletaId] ?? null;

            if ($outro === null || $outro === $indice) {
                continue;
            }

            $adjacencia[$indice][] = $outro;
            $adjacencia[$outro][] = $indice;
        }

        $cor = array_fill(0, count($unidades), -1);
        $componentes = [];

        for ($inicio = 0; $inicio < count($unidades); $inicio++) {
            if ($cor[$inicio] !== -1) {
                continue;
            }

            $cor[$inicio] = 0;
            $fila = [[$inicio, 0]];
            $componente = [];

            while ($fila !== []) {
                [$atual, $atualCor] = array_shift($fila);
                $componente[] = [$atual, $atualCor];

                foreach (array_unique($adjacencia[$atual]) as $vizinho) {
                    if ($cor[$vizinho] === -1) {
                        $cor[$vizinho] = 1 - $atualCor;
                        $fila[] = [$vizinho, 1 - $atualCor];
                    } elseif ($cor[$vizinho] === $atualCor) {
                        throw new RegraDeJogo('Não foi possível separar a folga do 2º do mesmo grupo.');
                    }
                }
            }

            $componentes[] = $componente;
        }

        $escolhas = [];

        foreach ($componentes as $componente) {
            $lados = [0 => [], 1 => []];

            foreach ($componente as [$unidade, $color]) {
                $lados[$color][] = $unidade;
            }

            $escolhas[] = $lados;
        }

        $meta = intdiv($tamanho, 4);
        $flips = $this->escolherLados($escolhas, $unidades, $meta);
        $metades = [[], []];

        foreach ($escolhas as $indice => $lados) {
            foreach ([0, 1] as $color) {
                $metade = $flips[$indice] ? 1 - $color : $color;

                foreach ($lados[$color] as $unidade) {
                    $metades[$metade][] = $unidades[$unidade];
                }
            }
        }

        $ordenar = function (array &$lista): void {
            usort($lista, fn (array $a, array $b): int => $a['a']->chave() <=> $b['a']->chave());
        };
        $ordenar($metades[0]);
        $ordenar($metades[1]);

        return [...$metades[0], ...$metades[1]];
    }

    /**
     * Entre as distribuições que fecham a chave, fica a que melhor reparte as folgas.
     *
     * @param  list<array{0: list<int>, 1: list<int>}>  $escolhas
     * @param  list<array{a: Classificado, b: ?Classificado}>  $unidades
     * @return list<bool>
     */
    private function escolherLados(array $escolhas, array $unidades, int $meta): array
    {
        $melhor = null;
        $melhorNota = PHP_INT_MAX;
        $quantidade = count($escolhas);

        $caminhar = function (int $indice, int $soma, int $folgas0, int $jogos0, array $flips) use (&$caminhar, &$melhor, &$melhorNota, $escolhas, $unidades, $meta, $quantidade): void {
            if ($indice === $quantidade) {
                if ($soma !== $meta) {
                    return;
                }

                $folgas1 = 0;
                $jogos1 = 0;

                foreach ($unidades as $unidade) {
                    if ($unidade['b'] === null) {
                        $folgas1++;
                    } else {
                        $jogos1++;
                    }
                }

                $folgas1 -= $folgas0;
                $jogos1 -= $jogos0;
                $nota = (abs($folgas0 - $folgas1) * 100) + abs($jogos0 - $jogos1);

                if ($nota < $melhorNota) {
                    $melhorNota = $nota;
                    $melhor = $flips;
                }

                return;
            }

            foreach ([false, true] as $flip) {
                $colorNaMetade0 = $flip ? 1 : 0;
                $folgas = $folgas0;
                $jogos = $jogos0;

                foreach ($escolhas[$indice][$colorNaMetade0] as $unidade) {
                    if ($unidades[$unidade]['b'] === null) {
                        $folgas++;
                    } else {
                        $jogos++;
                    }
                }

                $caminhar(
                    $indice + 1,
                    $soma + count($escolhas[$indice][$colorNaMetade0]),
                    $folgas,
                    $jogos,
                    [...$flips, $flip],
                );
            }
        };

        $caminhar(0, 0, 0, 0, []);

        if ($melhor === null) {
            throw new RegraDeJogo('Não foi possível montar as metades da chave.');
        }

        return $melhor;
    }

    /**
     * @param  list<array{a: Classificado, b: ?Classificado}>  $slots
     * @return list<JogoChave>
     */
    private function arvore(array $slots, int $tamanho): array
    {
        $fases = match ($tamanho) {
            2 => ['final'],
            4 => ['semi', 'final'],
            8 => ['quartas', 'semi', 'final'],
            16 => ['oitavas', 'quartas', 'semi', 'final'],
            default => throw new RegraDeJogo('Tamanho de chave inválido.'),
        };

        $rodada = [];

        foreach ($slots as $slot) {
            $bye = ! $slot['b'] instanceof Classificado;
            $rodada[] = [
                'atletaA' => $slot['a']->atletaId,
                'atletaB' => $bye ? null : $slot['b']->atletaId,
                'rotuloA' => $slot['a']->chave(),
                'rotuloB' => $bye ? null : $slot['b']->chave(),
                'bye' => $bye,
                'vencedor' => $bye ? $slot['a']->atletaId : null,
                'rotuloVencedor' => $bye ? $slot['a']->chave() : null,
                'aguardandoA' => false,
                'aguardandoB' => false,
                'origemA' => null,
                'origemB' => null,
                'sxs' => ! $bye && $slot['a']->posicao === 2 && $slot['b']->posicao === 2,
            ];
        }

        $rodadas = [$rodada];

        while (count($rodadas[count($rodadas) - 1]) > 1) {
            $anterior = $rodadas[count($rodadas) - 1];
            $proxima = [];

            for ($i = 0; $i < count($anterior); $i += 2) {
                $esquerda = $anterior[$i];
                $direita = $anterior[$i + 1];
                $no = [
                    'atletaA' => null,
                    'atletaB' => null,
                    'rotuloA' => null,
                    'rotuloB' => null,
                    'bye' => false,
                    'vencedor' => null,
                    'rotuloVencedor' => null,
                    'aguardandoA' => true,
                    'aguardandoB' => true,
                    'origemA' => $i,
                    'origemB' => $i + 1,
                    'sxs' => false,
                ];

                if ($esquerda['vencedor'] !== null) {
                    $no['atletaA'] = $esquerda['vencedor'];
                    $no['rotuloA'] = $esquerda['rotuloVencedor'];
                    $no['aguardandoA'] = false;
                }

                if ($direita['vencedor'] !== null) {
                    $no['atletaB'] = $direita['vencedor'];
                    $no['rotuloB'] = $direita['rotuloVencedor'];
                    $no['aguardandoB'] = false;
                }

                $proxima[] = $no;
            }

            $rodadas[] = $proxima;
        }

        $jogos = [];

        foreach ($rodadas as $indice => $nos) {
            foreach ($nos as $slot => $no) {
                $jogos[] = new JogoChave(
                    fase: $fases[$indice],
                    rodada: $indice + 1,
                    slot: $slot,
                    atletaAId: $no['atletaA'],
                    atletaBId: $no['atletaB'],
                    rotuloA: $no['rotuloA'],
                    rotuloB: $no['rotuloB'],
                    bye: $no['bye'],
                    vencedorId: $no['vencedor'],
                    slotOrigemA: $no['origemA'],
                    slotOrigemB: $no['origemB'],
                    aguardandoA: $no['aguardandoA'],
                    aguardandoB: $no['aguardandoB'],
                    segundoContraSegundo: $no['sxs'],
                );
            }
        }

        return $jogos;
    }
}
