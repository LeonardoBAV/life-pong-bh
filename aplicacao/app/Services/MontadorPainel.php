<?php

declare(strict_types=1);

namespace App\Services;

use App\Dominio\Chave\JogoChave;
use App\Dominio\RegraDeJogo;
use App\Enums\Colocacao;
use App\Enums\FasePartida;
use App\Enums\StatusEdicao;
use App\Enums\StatusInscricao;
use App\Enums\StatusPartida;
use App\Models\Edicao;
use App\Models\Grupo;
use App\Models\Partida;
use Illuminate\Support\Collection;

class MontadorPainel
{
    public function __construct(
        private readonly CicloEdicao $ciclo = new CicloEdicao,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function montar(Edicao $edicao, bool $admin): array
    {
        $edicao->load([
            'inscricoes.atleta',
            'grupos.atletas.atleta',
            'grupos.partidas.sets',
            'grupos.partidas.atletaA',
            'grupos.partidas.atletaB',
            'partidas.sets',
            'partidas.atletaA',
            'partidas.atletaB',
            'pontuacoes.atleta',
        ]);

        $confirmados = $edicao->inscricoes->where('status', StatusInscricao::Confirmado)->count();
        $espera = $edicao->inscricoes->where('status', StatusInscricao::Espera)->count();

        return [
            'titulo' => $edicao->titulo(),
            'status' => $edicao->status->label(),
            'statusValor' => $edicao->status->value,
            'categoria' => $edicao->categoria?->label(),
            'modelo' => $edicao->modelo_grupos->label(),
            'local' => $edicao->local,
            'observacao' => $edicao->observacao,
            'campeao' => $edicao->pontuacoes->firstWhere('colocacao', Colocacao::Campeao)?->atleta?->nomeExibicao(),
            'max' => $edicao->max_jogadores,
            'confirmados' => $confirmados,
            'espera' => $espera,
            'vagas' => max(0, $edicao->max_jogadores - $confirmados),
            'inscricoesAbertas' => $edicao->status === StatusEdicao::InscricoesAbertas,
            'grade' => $confirmados >= 2 ? $this->ciclo->descreverGrade($edicao) : null,
            'admin' => $admin,
            'podeDesfazerSorteio' => $admin && $this->ciclo->podeDesfazerSorteio($edicao),
            'alteraInscricoes' => $admin && ! in_array($edicao->status, [
                StatusEdicao::MataMata,
                StatusEdicao::Encerrada,
                StatusEdicao::Cancelada,
            ], true),
            'inscricoes' => $edicao->inscricoes
                ->sortBy([
                    ['created_at', 'asc'],
                    ['id', 'asc'],
                ])
                ->map(fn ($inscricao): array => [
                    'id' => $inscricao->id,
                    'atletaId' => $inscricao->atleta_id,
                    'nome' => $inscricao->atleta->nome,
                    'apelido' => $inscricao->atleta->apelido,
                    'status' => $inscricao->status->label(),
                    'statusValor' => $inscricao->status->value,
                    'confirmado' => $inscricao->status === StatusInscricao::Confirmado,
                    'espera' => $inscricao->status === StatusInscricao::Espera,
                    'inscritoEm' => $inscricao->created_at?->timezone('America/Sao_Paulo')->format('H:i'),
                ])
                ->values()
                ->all(),
            'grupos' => $edicao->grupos->sortBy('letra')->map(fn (Grupo $grupo): array => $this->grupo($grupo, $admin))->values()->all(),
            'draw' => $this->draw($edicao),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function sumulasDoAtleta(Edicao $edicao, ?int $atletaId): array
    {
        if ($atletaId === null) {
            return [];
        }

        $edicao->loadMissing([
            'partidas.sets',
            'partidas.atletaA',
            'partidas.atletaB',
            'partidas.grupo',
        ]);

        return $edicao->partidas
            ->filter(fn (Partida $partida): bool => $partida->atleta_a_id === $atletaId || $partida->atleta_b_id === $atletaId)
            ->sort(function (Partida $a, Partida $b): int {
                $faseA = $a->fase === FasePartida::Grupos ? 0 : 1;
                $faseB = $b->fase === FasePartida::Grupos ? 0 : 1;

                return [$faseA, $a->rodada ?? 0, $a->slot ?? 0, $a->id]
                    <=> [$faseB, $b->rodada ?? 0, $b->slot ?? 0, $b->id];
            })
            ->map(fn (Partida $partida): array => [
                'id' => $partida->id,
                'fase' => $partida->fase === FasePartida::Grupos
                    ? 'Grupo '.($partida->grupo?->letra ?? '')
                    : $partida->fase->label(),
                'atletaAId' => $partida->atleta_a_id,
                'atletaBId' => $partida->atleta_b_id,
                'nomeA' => $partida->atletaA?->nomeExibicao() ?? 'Aguardando',
                'nomeB' => $partida->status === StatusPartida::Bye
                    ? 'Folga'
                    : ($partida->atletaB?->nomeExibicao() ?? 'Aguardando'),
                'placar' => $this->placar($partida),
                'bye' => $partida->status === StatusPartida::Bye,
                'sets' => $partida->sets->sortBy('numero')->map(fn ($set): array => [
                    'numero' => $set->numero,
                    'pontosA' => $set->pontos_a,
                    'pontosB' => $set->pontos_b,
                ])->values()->all(),
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function grupo(Grupo $grupo, bool $admin): array
    {
        $ordem = $this->ciclo->ordemDoGrupo($grupo);
        $completo = $grupo->partidas->isNotEmpty()
            && $grupo->partidas->every(fn (Partida $partida): bool => $partida->vencedor_id !== null);
        $temResultado = $grupo->partidas->contains(fn (Partida $partida): bool => $partida->vencedor_id !== null);
        $classificam = array_flip(array_slice($ordem, 0, 2));

        return [
            'letra' => $grupo->letra,
            'completo' => $completo,
            'temResultado' => $temResultado,
            'atletas' => $grupo->atletas->map(fn ($vinculo): array => [
                'atletaId' => $vinculo->atleta_id,
                'nome' => $vinculo->atleta->nomeExibicao(),
                'pote' => $vinculo->pote,
                'ranking' => $vinculo->posicao_ranking,
                'desempate' => $admin ? $vinculo->desempate_sorteio : null,
                'classifica' => $temResultado ? isset($classificam[$vinculo->atleta_id]) : null,
            ])->values()->all(),
            'jogos' => $grupo->partidas->map(fn (Partida $partida): array => [
                'id' => $partida->id,
                'atletaAId' => $partida->atleta_a_id,
                'atletaBId' => $partida->atleta_b_id,
                'nomeA' => $partida->atletaA?->nomeExibicao(),
                'nomeB' => $partida->atletaB?->nomeExibicao(),
                'placar' => $this->placar($partida),
                'sets' => $partida->sets->sortBy('numero')->map(fn ($set): array => [
                    'numero' => $set->numero,
                    'pontosA' => $set->pontos_a,
                    'pontosB' => $set->pontos_b,
                ])->values()->all(),
                'status' => $partida->status->label(),
            ])->values()->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function draw(Edicao $edicao): array
    {
        $mata = $edicao->partidas
            ->filter(fn (Partida $partida): bool => $partida->fase !== FasePartida::Grupos)
            ->sortBy('slot')
            ->sortBy('rodada')
            ->values();

        if ($mata->isNotEmpty()) {
            return $this->drawDasPartidas($edicao, $mata);
        }

        if (! $this->ciclo->gruposEncerrados($edicao)) {
            return [
                'pronto' => false,
                'mensagem' => 'O Draw aparece quando todos os jogos da fase de grupos tiverem vencedor.',
                'rodadas' => [],
            ];
        }

        try {
            $previa = $this->ciclo->previaChave($edicao);
        } catch (RegraDeJogo $excecao) {
            return [
                'pronto' => false,
                'mensagem' => $excecao->getMessage(),
                'rodadas' => [],
            ];
        }

        $nomes = $edicao->grupos->flatMap->atletas->mapWithKeys(
            fn ($vinculo): array => [$vinculo->atleta_id => $vinculo->atleta->nomeExibicao()],
        );

        $rodadas = collect($previa->jogos)->groupBy('rodada')->map(function ($jogos) use ($nomes): array {
            $primeiro = $jogos->first();

            return [
                'titulo' => FasePartida::from($primeiro->fase)->label(),
                'jogos' => $jogos->map(fn (JogoChave $jogo): array => [
                    'id' => null,
                    'bye' => $jogo->bye,
                    'linhas' => [
                        $this->linhaPrevia($jogo->atletaAId, $jogo->rotuloA, $jogo->aguardandoA, $nomes),
                        $jogo->bye
                            ? ['nome' => 'Folga', 'origem' => null, 'sets' => null, 'folga' => true, 'aguardando' => false, 'venceu' => false, 'wo' => false]
                            : $this->linhaPrevia($jogo->atletaBId, $jogo->rotuloB, $jogo->aguardandoB, $nomes),
                    ],
                ])->values()->all(),
            ];
        })->values()->all();

        return [
            'pronto' => true,
            'previa' => $edicao->status !== StatusEdicao::MataMata && $edicao->status !== StatusEdicao::Encerrada,
            'folgas' => $previa->quemFolga,
            'avisoSegundo' => $previa->temSegundoContraSegundo,
            'rodadas' => $rodadas,
            'altura' => max(1, count($rodadas[0]['jogos'] ?? [])) * 112,
        ];
    }

    /**
     * @param  Collection<int, Partida>  $mata
     * @return array<string, mixed>
     */
    private function drawDasPartidas(Edicao $edicao, $mata): array
    {
        $origens = [];

        foreach ($edicao->grupos as $grupo) {
            foreach ($grupo->atletas as $vinculo) {
                if (in_array($vinculo->posicao, [1, 2], true)) {
                    $origens[$vinculo->atleta_id] = $grupo->letra.$vinculo->posicao;
                }
            }
        }

        $rodadas = $mata->groupBy('rodada')->sortKeys()->map(function ($jogos) use ($origens): array {
            return [
                'titulo' => $jogos->first()->fase->label(),
                'jogos' => $jogos->sortBy('slot')->map(function (Partida $partida) use ($origens): array {
                    return [
                        'id' => $partida->id,
                        'atletaAId' => $partida->atleta_a_id,
                        'atletaBId' => $partida->atleta_b_id,
                        'bye' => $partida->status === StatusPartida::Bye,
                        'linhas' => [
                            $this->linhaPartida($partida, 'a', $origens),
                            $partida->status === StatusPartida::Bye
                                ? ['nome' => 'Folga', 'origem' => null, 'sets' => null, 'folga' => true, 'aguardando' => false, 'venceu' => false, 'wo' => false]
                                : $this->linhaPartida($partida, 'b', $origens),
                        ],
                    ];
                })->values()->all(),
            ];
        })->values()->all();

        $primeira = $mata->where('rodada', $mata->min('rodada'));
        $folgas = $primeira->where('status', StatusPartida::Bye)->map(function (Partida $partida) use ($origens): string {
            return $origens[$partida->atleta_a_id] ?? ($partida->atletaA?->nome ?? 'Folga');
        })->values()->all();

        $aviso = $primeira->contains(function (Partida $partida) use ($origens): bool {
            if ($partida->status === StatusPartida::Bye || $partida->atleta_a_id === null || $partida->atleta_b_id === null) {
                return false;
            }

            $a = $origens[$partida->atleta_a_id] ?? '';
            $b = $origens[$partida->atleta_b_id] ?? '';

            return str_ends_with($a, '2') && str_ends_with($b, '2');
        });

        return [
            'pronto' => true,
            'previa' => false,
            'folgas' => $folgas,
            'avisoSegundo' => $aviso,
            'rodadas' => $rodadas,
            'altura' => max(1, count($rodadas[0]['jogos'] ?? [])) * 112,
        ];
    }

    /**
     * @param  Collection<int, string>  $nomes
     * @return array<string, mixed>
     */
    private function linhaPrevia(?int $atletaId, ?string $rotulo, bool $aguardando, $nomes): array
    {
        if ($aguardando || $atletaId === null) {
            return ['nome' => 'Aguardando', 'origem' => null, 'sets' => null, 'folga' => false, 'aguardando' => true, 'venceu' => false, 'wo' => false];
        }

        return [
            'nome' => $nomes[$atletaId] ?? 'Atleta',
            'origem' => $rotulo,
            'sets' => null,
            'folga' => false,
            'aguardando' => false,
            'venceu' => false,
            'wo' => false,
        ];
    }

    /**
     * @param  array<int, string>  $origens
     * @return array<string, mixed>
     */
    private function linhaPartida(Partida $partida, string $lado, array $origens): array
    {
        $atleta = $lado === 'a' ? $partida->atletaA : $partida->atletaB;
        $id = $lado === 'a' ? $partida->atleta_a_id : $partida->atleta_b_id;

        if ($atleta === null) {
            return ['nome' => 'Aguardando', 'origem' => null, 'sets' => null, 'folga' => false, 'aguardando' => true, 'venceu' => false, 'wo' => false];
        }

        $sets = null;

        if ($partida->status === StatusPartida::Encerrada) {
            $meus = $lado === 'a' ? 'pontos_a' : 'pontos_b';
            $outros = $lado === 'a' ? 'pontos_b' : 'pontos_a';
            $sets = $partida->sets->filter(fn ($set): bool => $set->{$meus} > $set->{$outros})->count();
        }

        return [
            'nome' => $atleta->nomeExibicao(),
            'origem' => $origens[$id] ?? null,
            'sets' => $sets,
            'folga' => false,
            'aguardando' => false,
            'venceu' => $partida->vencedor_id === $id && $partida->status !== StatusPartida::Bye,
            'wo' => $partida->status === StatusPartida::Wo && $partida->vencedor_id === $id,
        ];
    }

    private function placar(Partida $partida): string
    {
        if ($partida->status === StatusPartida::Wo) {
            return 'WO';
        }

        if ($partida->sets->isEmpty()) {
            return 'Aguardando';
        }

        $ganhosA = $partida->sets->filter(fn ($set): bool => $set->pontos_a > $set->pontos_b)->count();
        $ganhosB = $partida->sets->filter(fn ($set): bool => $set->pontos_b > $set->pontos_a)->count();

        return $ganhosA.' - '.$ganhosB;
    }
}
