<?php

declare(strict_types=1);

namespace App\Services;

use App\Dominio\Chave\Classificado;
use App\Dominio\Chave\GeradorChave;
use App\Dominio\Chave\PreviaChave;
use App\Dominio\Grupos\AtletaSorteio;
use App\Dominio\Grupos\ClassificadorGrupo;
use App\Dominio\Grupos\FormadorGrupos;
use App\Dominio\Grupos\JogoGrupo;
use App\Dominio\Grupos\SorteioPotes;
use App\Dominio\Ranking\CalculadoraCategoria;
use App\Dominio\Ranking\CalculadoraRanking;
use App\Dominio\Ranking\LinhaRanking;
use App\Dominio\Ranking\PontuacaoRanking;
use App\Dominio\RegraDeJogo;
use App\Dominio\Sets\ValidadorPartida;
use App\Dominio\Sumula\AutorizacaoSumula;
use App\Enums\Colocacao;
use App\Enums\FasePartida;
use App\Enums\ModeloGrupos;
use App\Enums\StatusEdicao;
use App\Enums\StatusInscricao;
use App\Enums\StatusPartida;
use App\Models\Atleta;
use App\Models\Edicao;
use App\Models\Grupo;
use App\Models\GrupoAtleta;
use App\Models\Inscricao;
use App\Models\Partida;
use App\Models\Pontuacao;
use App\Models\Rachao;
use App\Models\Usuario;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class CicloEdicao
{
    public function __construct(
        private readonly FormadorGrupos $formador = new FormadorGrupos,
        private readonly SorteioPotes $sorteio = new SorteioPotes,
        private readonly ClassificadorGrupo $classificador = new ClassificadorGrupo,
        private readonly GeradorChave $gerador = new GeradorChave,
        private readonly CalculadoraCategoria $categorias = new CalculadoraCategoria,
        private readonly CalculadoraRanking $rankingCalc = new CalculadoraRanking,
        private readonly ValidadorPartida $validadorPartida = new ValidadorPartida,
        private readonly AutorizacaoSumula $autorizacao = new AutorizacaoSumula,
    ) {}

    public function criar(array $dados): Edicao
    {
        return DB::transaction(function () use ($dados): Edicao {
            $rachao = Rachao::atual();
            $data = Carbon::parse($dados['data'], 'America/Sao_Paulo')->toDateString();

            $max = (int) $dados['max_jogadores'];

            if ($max < 4) {
                throw new RegraDeJogo('O teto de jogadores é no mínimo 4.');
            }

            if (Edicao::query()->where('rachao_id', $rachao->id)->whereDate('data', $data)->exists()) {
                throw new RegraDeJogo('Já existe uma edição nesta data.');
            }

            $numero = (int) ($dados['numero'] ?? ((int) $rachao->edicoes()->max('numero') + 1));

            return Edicao::query()->create([
                'rachao_id' => $rachao->id,
                'numero' => $numero,
                'data' => $data,
                'max_jogadores' => $max,
                'modelo_grupos' => $dados['modelo_grupos'] ?? ModeloGrupos::TriosEDuplas,
                'status' => StatusEdicao::Rascunho,
                'local' => $dados['local'] ?? null,
                'observacao' => $dados['observacao'] ?? null,
            ]);
        });
    }

    public function abrirInscricoes(Edicao $edicao): Edicao
    {
        $this->exigir($edicao, [StatusEdicao::Rascunho]);

        $edicao->update(['status' => StatusEdicao::InscricoesAbertas]);

        return $edicao->refresh();
    }

    public function fecharInscricoes(Edicao $edicao): Edicao
    {
        return DB::transaction(function () use ($edicao): Edicao {
            $this->exigir($edicao, [StatusEdicao::InscricoesAbertas]);
            $confirmados = $this->confirmados($edicao);

            if ($confirmados < 4) {
                throw new RegraDeJogo('Menos de 4 confirmados não fecha a inscrição.');
            }

            $edicao->update([
                'status' => StatusEdicao::InscricoesFechadas,
                'categoria' => $this->categorias->peloNumero($confirmados),
            ]);

            return $edicao->refresh();
        });
    }

    public function reabrirInscricoes(Edicao $edicao): Edicao
    {
        return DB::transaction(function () use ($edicao): Edicao {
            $this->exigir($edicao, [StatusEdicao::InscricoesFechadas]);

            if ($edicao->grupos()->exists()) {
                throw new RegraDeJogo('Desfaça o sorteio antes de reabrir as inscrições.');
            }

            $edicao->update([
                'status' => StatusEdicao::InscricoesAbertas,
                'categoria' => null,
            ]);

            return $edicao->refresh();
        });
    }

    public function inscrever(Edicao $edicao, Atleta $atleta, StatusInscricao $status): Inscricao
    {
        return DB::transaction(function () use ($edicao, $atleta, $status): Inscricao {
            if (in_array($edicao->status, [StatusEdicao::Encerrada, StatusEdicao::Cancelada, StatusEdicao::MataMata], true)) {
                throw new RegraDeJogo('Não dá para alterar a inscrição nesta fase.');
            }

            $existente = Inscricao::query()
                ->where('edicao_id', $edicao->id)
                ->where('atleta_id', $atleta->id)
                ->first();

            if (! $atleta->ativo && $existente === null) {
                throw new RegraDeJogo('Atleta inativo não entra em edição nova.');
            }

            if ($edicao->grupos()->exists() && $status === StatusInscricao::Confirmado && $existente?->status !== StatusInscricao::Confirmado) {
                if ($this->temPlacarGrupo($edicao)) {
                    throw new RegraDeJogo('Já existe placar. Não dá para alterar a inscrição.');
                }

                $this->desfazerGruposSemPlacar($edicao);
            }

            if ($status === StatusInscricao::Confirmado && $existente?->status !== StatusInscricao::Confirmado) {
                if ($this->confirmados($edicao) >= $edicao->max_jogadores) {
                    throw new RegraDeJogo('Os confirmados já atingiram o teto.');
                }
            }

            $statusAnterior = $existente?->status;

            $inscricao = Inscricao::query()->updateOrCreate(
                ['edicao_id' => $edicao->id, 'atleta_id' => $atleta->id],
                ['status' => $status],
            );

            if ($status === StatusInscricao::Ausente) {
                $this->tratarAusencia($edicao, $atleta);
            }

            $edicaoAtual = $edicao->fresh() ?? $edicao;

            if (
                $edicaoAtual->status === StatusEdicao::InscricoesAbertas
                && $statusAnterior === StatusInscricao::Confirmado
                && $status !== StatusInscricao::Confirmado
            ) {
                $this->promoverListaEspera(
                    $edicaoAtual,
                    $status === StatusInscricao::Espera ? $atleta->id : null,
                );
            }

            return $inscricao->fresh() ?? $inscricao;
        });
    }

    public function inscreverJogador(Edicao $edicao, Atleta $atleta): Inscricao
    {
        return DB::transaction(function () use ($edicao, $atleta): Inscricao {
            $edicao = Edicao::query()->whereKey($edicao->id)->lockForUpdate()->firstOrFail();

            if ($edicao->status !== StatusEdicao::InscricoesAbertas) {
                throw new RegraDeJogo('As inscrições desta edição não estão abertas.');
            }

            $existente = Inscricao::query()
                ->where('edicao_id', $edicao->id)
                ->where('atleta_id', $atleta->id)
                ->lockForUpdate()
                ->first();

            if ($existente && in_array($existente->status, [StatusInscricao::Confirmado, StatusInscricao::Espera], true)) {
                return $existente;
            }

            $status = $this->confirmados($edicao) >= $edicao->max_jogadores
                ? StatusInscricao::Espera
                : StatusInscricao::Confirmado;

            return $this->inscrever($edicao, $atleta, $status);
        });
    }

    public function cancelarInscricaoDoJogador(Edicao $edicao, Atleta $atleta): void
    {
        DB::transaction(function () use ($edicao, $atleta): void {
            $edicao = Edicao::query()->whereKey($edicao->id)->lockForUpdate()->firstOrFail();

            if ($edicao->status !== StatusEdicao::InscricoesAbertas) {
                throw new RegraDeJogo('Só dá para cancelar enquanto as inscrições estão abertas.');
            }

            $inscricao = Inscricao::query()
                ->where('edicao_id', $edicao->id)
                ->where('atleta_id', $atleta->id)
                ->lockForUpdate()
                ->first();

            if ($inscricao === null || ! in_array($inscricao->status, [StatusInscricao::Confirmado, StatusInscricao::Espera], true)) {
                throw new RegraDeJogo('Você não está inscrito nesta edição.');
            }

            $this->removerInscricao($edicao, $inscricao);
        });
    }

    /**
     * @param  array{nome: string, email: string, apelido?: string|null, telefone?: string|null, password?: string|null}  $dados
     */
    public function cadastrarEInscrever(Edicao $edicao, array $dados, StatusInscricao $status): Inscricao
    {
        return DB::transaction(function () use ($edicao, $dados, $status): Inscricao {
            $atleta = app(CadastroAtleta::class)->criar($dados);

            return $this->inscrever($edicao, $atleta, $status);
        });
    }

    /**
     * @param  list<int>  $inscricaoIds
     */
    public function removerInscricoes(Edicao $edicao, array $inscricaoIds): void
    {
        $ids = array_values(array_unique(array_map('intval', $inscricaoIds)));

        if ($ids === []) {
            throw new RegraDeJogo('Selecione ao menos uma inscrição.');
        }

        DB::transaction(function () use ($edicao, $ids): void {
            foreach ($ids as $id) {
                $inscricao = Inscricao::query()
                    ->where('edicao_id', $edicao->id)
                    ->whereKey($id)
                    ->first();

                if ($inscricao === null) {
                    throw new RegraDeJogo('Inscrição não encontrada nesta edição.');
                }

                $this->removerInscricao($edicao->fresh(), $inscricao);
            }
        });
    }

    public function removerInscricao(Edicao $edicao, Inscricao $inscricao): void
    {
        DB::transaction(function () use ($edicao, $inscricao): void {
            if ($inscricao->edicao_id !== $edicao->id) {
                throw new RegraDeJogo('Inscrição não encontrada nesta edição.');
            }

            if (in_array($edicao->status, [StatusEdicao::Encerrada, StatusEdicao::Cancelada, StatusEdicao::MataMata], true)) {
                throw new RegraDeJogo('Não dá para alterar a inscrição nesta fase.');
            }

            $atleta = $inscricao->atleta()->firstOrFail();
            $temResultado = $edicao->partidas()
                ->whereNotNull('vencedor_id')
                ->where(function ($query) use ($atleta): void {
                    $query->where('atleta_a_id', $atleta->id)->orWhere('atleta_b_id', $atleta->id);
                })
                ->exists();

            if ($temResultado) {
                throw new RegraDeJogo('Este atleta já tem resultado nesta edição. Marque como ausente.');
            }

            $eraConfirmado = $inscricao->status === StatusInscricao::Confirmado;

            if ($eraConfirmado) {
                $inscricao->update(['status' => StatusInscricao::Ausente]);
                $this->tratarAusencia($edicao->fresh(), $atleta);
            }

            $inscricao->delete();

            $edicaoAtual = $edicao->fresh() ?? $edicao;

            if ($eraConfirmado && $edicaoAtual->status === StatusEdicao::InscricoesAbertas) {
                $this->promoverListaEspera($edicaoAtual);
            }
        });
    }

    public function atualizarTeto(Edicao $edicao, int $max): void
    {
        DB::transaction(function () use ($edicao, $max): void {
            $edicao = Edicao::query()->whereKey($edicao->id)->lockForUpdate()->firstOrFail();

            if ($max < 4) {
                throw new RegraDeJogo('O teto de jogadores é no mínimo 4.');
            }

            if ($max < $this->confirmados($edicao)) {
                throw new RegraDeJogo('O teto não pode ficar abaixo dos confirmados.');
            }

            $edicao->update(['max_jogadores' => $max]);

            $edicaoAtual = $edicao->fresh() ?? $edicao;

            if ($edicaoAtual->status === StatusEdicao::InscricoesAbertas) {
                $this->promoverListaEspera($edicaoAtual);
            }
        });
    }

    public function atualizarModelo(Edicao $edicao, ModeloGrupos $modelo, bool $apagarGrupos = false): void
    {
        DB::transaction(function () use ($edicao, $modelo, $apagarGrupos): void {
            if (in_array($edicao->status, [StatusEdicao::Encerrada, StatusEdicao::Cancelada, StatusEdicao::MataMata], true)) {
                throw new RegraDeJogo('Não dá para mudar o modelo nesta fase.');
            }

            if ($edicao->grupos()->exists()) {
                if (! $apagarGrupos) {
                    throw new RegraDeJogo('Mudar o modelo depois do sorteio exige apagar os grupos.');
                }

                if ($this->temPlacarGrupo($edicao)) {
                    throw new RegraDeJogo('Já existe placar. Apague os resultados antes de mudar o modelo.');
                }

                $this->limparGrupos($edicao);

                if (in_array($edicao->status, [StatusEdicao::GruposDefinidos, StatusEdicao::FaseGrupos], true)) {
                    $edicao->update(['status' => StatusEdicao::InscricoesFechadas]);
                }
            }

            $edicao->update(['modelo_grupos' => $modelo]);
        });
    }

    public function podeDesfazerSorteio(Edicao $edicao): bool
    {
        return in_array($edicao->status, [
            StatusEdicao::InscricoesFechadas,
            StatusEdicao::GruposDefinidos,
            StatusEdicao::FaseGrupos,
        ], true)
            && $edicao->grupos()->exists()
            && ! $this->temPlacarGrupo($edicao);
    }

    public function desfazerSorteio(Edicao $edicao): Edicao
    {
        return DB::transaction(function () use ($edicao): Edicao {
            if (! $this->podeDesfazerSorteio($edicao)) {
                throw new RegraDeJogo('Não dá para desfazer o sorteio nesta fase.');
            }

            $this->desfazerGruposSemPlacar($edicao);

            return $edicao->refresh();
        });
    }

    public function sortear(Edicao $edicao, ?int $semente = null): Edicao
    {
        return DB::transaction(function () use ($edicao, $semente): Edicao {
            $edicao = $edicao->fresh() ?? $edicao;

            if ($edicao->status === StatusEdicao::Rascunho) {
                $edicao = $this->abrirInscricoes($edicao);
            }

            if ($edicao->status === StatusEdicao::InscricoesAbertas) {
                $edicao = $this->fecharInscricoes($edicao);
            }

            if (! in_array($edicao->status, [StatusEdicao::InscricoesFechadas, StatusEdicao::GruposDefinidos, StatusEdicao::FaseGrupos], true)) {
                throw new RegraDeJogo('Feche as inscrições antes de sortear.');
            }

            if ($this->temPlacarGrupo($edicao)) {
                throw new RegraDeJogo('O primeiro placar trava o sorteio.');
            }

            $confirmados = $edicao->inscricoes()
                ->where('status', StatusInscricao::Confirmado)
                ->with('atleta')
                ->get();

            if ($confirmados->count() < 4) {
                throw new RegraDeJogo('Menos de 4 confirmados não gera grupos.');
            }

            $this->limparGrupos($edicao);

            $tamanhos = $this->formador->tamanhos($edicao->modelo_grupos->value, $confirmados->count());
            $grupos = $this->sorteio->sortear(
                $tamanhos,
                $this->atletasParaSorteio($confirmados),
                $semente ?? random_int(1, 999_999_999),
            );

            foreach ($grupos as $grupo) {
                $registro = $edicao->grupos()->create(['letra' => $grupo->letra]);

                foreach ($grupo->atletas as $atleta) {
                    $registro->atletas()->create([
                        'atleta_id' => $atleta->atletaId,
                        'pote' => $atleta->pote,
                        'posicao_ranking' => $atleta->posicaoRanking,
                        'desempate_sorteio' => $atleta->desempate,
                    ]);
                }
            }

            $edicao->update(['status' => StatusEdicao::InscricoesFechadas]);

            return $edicao->refresh();
        });
    }

    public function confirmarGrupos(Edicao $edicao): Edicao
    {
        return DB::transaction(function () use ($edicao): Edicao {
            $this->exigir($edicao, [StatusEdicao::InscricoesFechadas]);

            if ($edicao->grupos()->count() === 0) {
                throw new RegraDeJogo('Gere o sorteio antes de confirmar os grupos.');
            }

            if ($this->confirmados($edicao) < 4) {
                throw new RegraDeJogo('Menos de 4 confirmados não gera grupos.');
            }

            $this->criarJogosDeGrupo($edicao);
            $edicao->update(['status' => StatusEdicao::GruposDefinidos]);

            return $edicao->refresh();
        });
    }

    public function iniciarFaseGrupos(Edicao $edicao): Edicao
    {
        $this->exigir($edicao, [StatusEdicao::GruposDefinidos]);

        if (! $edicao->partidas()->where('fase', FasePartida::Grupos)->exists()) {
            throw new RegraDeJogo('Os grupos ainda não estão travados.');
        }

        $edicao->update(['status' => StatusEdicao::FaseGrupos]);

        return $edicao->refresh();
    }

    public function trocar(Edicao $edicao, int $atletaA, int $atletaB): void
    {
        DB::transaction(function () use ($edicao, $atletaA, $atletaB): void {
            if ($this->temPlacarGrupo($edicao)) {
                throw new RegraDeJogo('O primeiro placar trava o sorteio.');
            }

            $vinculoA = $this->vinculo($edicao, $atletaA);
            $vinculoB = $this->vinculo($edicao, $atletaB);

            if ($vinculoA->grupo_id === $vinculoB->grupo_id) {
                throw new RegraDeJogo('Os dois atletas já estão no mesmo grupo.');
            }

            $grupoA = $vinculoA->grupo_id;
            $vinculoA->grupo_id = $vinculoB->grupo_id;
            $vinculoB->grupo_id = $grupoA;
            $vinculoA->save();
            $vinculoB->save();

            if ($edicao->partidas()->where('fase', FasePartida::Grupos)->exists()) {
                $edicao->partidas()->where('fase', FasePartida::Grupos)->delete();
                $this->criarJogosDeGrupo($edicao->fresh());
            }
        });
    }

    /**
     * @param  array{wo?: bool, vencedor_id?: int|null, mesa?: string|null, sets?: list<array{pontos_a: int, pontos_b: int}>}  $dados
     */
    public function lancarSumula(Usuario $usuario, Partida $partida, array $dados, bool $confirmarApagarChave = false): Partida
    {
        return DB::transaction(function () use ($usuario, $partida, $dados, $confirmarApagarChave): Partida {
            $partida->load('edicao');
            $edicao = $partida->edicao;
            $usuario->loadMissing('atleta');

            if (! $this->autorizacao->podeLancar(
                logado: true,
                admin: (bool) $usuario->admin,
                atletaDoUsuario: $usuario->atleta?->id,
                atletaA: $partida->atleta_a_id,
                atletaB: $partida->atleta_b_id,
                edicaoEncerrada: $edicao->status === StatusEdicao::Encerrada,
            )) {
                throw new RegraDeJogo('Súmula recusada para quem não está no jogo.');
            }

            if ($partida->status === StatusPartida::Bye || $partida->atleta_a_id === null || $partida->atleta_b_id === null) {
                throw new RegraDeJogo('Este jogo ainda não tem os dois atletas.');
            }

            if ($partida->fase === FasePartida::Grupos) {
                if (! in_array($edicao->status, [StatusEdicao::FaseGrupos, StatusEdicao::MataMata, StatusEdicao::Encerrada], true)) {
                    throw new RegraDeJogo('A fase de grupos ainda não começou.');
                }

                $doGrupo = GrupoAtleta::query()->where('grupo_id', $partida->grupo_id)->pluck('atleta_id')->all();

                if (! in_array($partida->atleta_a_id, $doGrupo, true) || ! in_array($partida->atleta_b_id, $doGrupo, true)) {
                    throw new RegraDeJogo('A partida de grupo precisa de dois atletas daquele grupo.');
                }

                if ($edicao->partidas()->where('fase', '!=', FasePartida::Grupos)->exists()) {
                    $temResultado = $edicao->partidas()
                        ->where('fase', '!=', FasePartida::Grupos)
                        ->whereIn('status', [StatusPartida::Encerrada, StatusPartida::Wo])
                        ->exists();

                    if ($temResultado && ! $confirmarApagarChave) {
                        throw new RegraDeJogo('Reeditar o grupo apaga o mata-mata. Confirme para continuar.');
                    }

                    $this->apagarMataMata($edicao);
                }
            } elseif (! in_array($edicao->status, [StatusEdicao::MataMata, StatusEdicao::Encerrada], true)) {
                throw new RegraDeJogo('O mata-mata ainda não começou.');
            }

            if (! empty($dados['wo'])) {
                $vencedor = (int) ($dados['vencedor_id'] ?? 0);

                if (! in_array($vencedor, [$partida->atleta_a_id, $partida->atleta_b_id], true)) {
                    throw new RegraDeJogo('O vencedor do WO precisa ser um dos dois atletas.');
                }

                $partida->sets()->delete();
                $partida->fill([
                    'status' => StatusPartida::Wo,
                    'vencedor_id' => $vencedor,
                ]);
            } else {
                $sets = array_values($dados['sets'] ?? []);
                $resultado = $this->validadorPartida->validar($sets);
                $partida->sets()->delete();

                foreach ($sets as $indice => $set) {
                    $partida->sets()->create([
                        'numero' => $indice + 1,
                        'pontos_a' => $set['pontos_a'],
                        'pontos_b' => $set['pontos_b'],
                    ]);
                }

                $partida->fill([
                    'status' => StatusPartida::Encerrada,
                    'vencedor_id' => $resultado->vencedor === 'a' ? $partida->atleta_a_id : $partida->atleta_b_id,
                ]);
            }

            $partida->fill([
                'mesa' => $dados['mesa'] ?? $partida->mesa,
                'sumula_usuario_id' => $usuario->id,
                'sumula_em' => now(),
            ]);
            $partida->save();

            if ($partida->fase === FasePartida::Grupos) {
                $this->atualizarClassificacao($partida->grupo()->firstOrFail());
            } else {
                $this->propagar($partida);
            }

            return $partida->refresh();
        });
    }

    public function previaChave(Edicao $edicao): PreviaChave
    {
        if (! $this->gruposEncerrados($edicao)) {
            throw new RegraDeJogo('A prévia espera todos os jogos da fase de grupos.');
        }

        foreach ($edicao->grupos()->get() as $grupo) {
            $this->atualizarClassificacao($grupo);
        }

        return $this->gerador->gerar($this->classificados($edicao));
    }

    public function confirmarChave(Edicao $edicao, bool $apagarResultados = false): Edicao
    {
        return DB::transaction(function () use ($edicao, $apagarResultados): Edicao {
            if (! in_array($edicao->status, [StatusEdicao::FaseGrupos, StatusEdicao::MataMata], true)) {
                throw new RegraDeJogo('A chave é confirmada depois da fase de grupos.');
            }

            if (! $this->gruposEncerrados($edicao)) {
                throw new RegraDeJogo('A chave só é gerada com todos os grupos encerrados.');
            }

            $temResultado = $edicao->partidas()
                ->where('fase', '!=', FasePartida::Grupos)
                ->whereIn('status', [StatusPartida::Encerrada, StatusPartida::Wo])
                ->exists();

            if ($temResultado && ! $apagarResultados) {
                throw new RegraDeJogo('Uma chave nova exige apagar os resultados do mata-mata.');
            }

            if ($edicao->partidas()->where('fase', '!=', FasePartida::Grupos)->exists()) {
                $this->apagarMataMata($edicao);
            }

            $previa = $this->previaChave($edicao);
            $this->persistirChave($edicao, $previa);
            $edicao->update(['status' => StatusEdicao::MataMata]);

            return $edicao->refresh();
        });
    }

    public function encerrar(Edicao $edicao): Edicao
    {
        return DB::transaction(function () use ($edicao): Edicao {
            $this->exigir($edicao, [StatusEdicao::MataMata]);
            $final = $edicao->partidas()->where('fase', FasePartida::Final)->first();

            if ($final === null || $final->vencedor_id === null) {
                throw new RegraDeJogo('Não se encerra a edição sem vencedor da final.');
            }

            $tabela = $edicao->rachao->tabelas()->where('categoria', $edicao->categoria->value)->firstOrFail();
            $edicao->pontuacoes()->delete();

            foreach ($this->colocacoes($edicao, $final) as $atletaId => $colocacao) {
                Pontuacao::query()->create([
                    'edicao_id' => $edicao->id,
                    'atleta_id' => $atletaId,
                    'data' => $edicao->data->toDateString(),
                    'colocacao' => $colocacao,
                    'categoria' => $edicao->categoria,
                    'pontos' => $tabela->pontos($colocacao),
                ]);
            }

            $edicao->update(['status' => StatusEdicao::Encerrada]);

            return $edicao->refresh();
        });
    }

    public function reabrir(Edicao $edicao): Edicao
    {
        $this->exigir($edicao, [StatusEdicao::Encerrada]);
        $edicao->pontuacoes()->delete();
        $edicao->update(['status' => StatusEdicao::MataMata]);

        return $edicao->refresh();
    }

    public function cancelar(Edicao $edicao): Edicao
    {
        if ($edicao->status === StatusEdicao::Encerrada) {
            throw new RegraDeJogo('Edição encerrada não cancela.');
        }

        $edicao->update(['status' => StatusEdicao::Cancelada]);

        return $edicao->refresh();
    }

    /**
     * @return list<LinhaRanking>
     */
    public function ranking(?string $hoje = null): array
    {
        $rachao = Rachao::atual();
        $hoje ??= now()->toDateString();
        $dtos = [];

        foreach (Pontuacao::query()->with(['atleta', 'edicao'])->get() as $pontuacao) {
            $dtos[] = new PontuacaoRanking(
                atletaId: $pontuacao->atleta_id,
                nome: $pontuacao->atleta->nome,
                data: $pontuacao->data->toDateString(),
                pontos: $pontuacao->pontos,
                edicaoId: $pontuacao->edicao_id,
                edicaoNumero: $pontuacao->edicao->numero,
                colocacao: $pontuacao->colocacao->label(),
                categoria: $pontuacao->categoria->label(),
            );
        }

        return $this->rankingCalc->calcular(
            $dtos,
            $rachao->ranking_validade_meses,
            $rachao->ranking_melhores,
            $hoje,
        );
    }

    /**
     * @return array{titulos: int, vitorias: int, derrotas: int, linhas: list<array<string, mixed>>}
     */
    public function historico(Atleta $atleta): array
    {
        $rachao = Rachao::atual();
        $hoje = now()->toDateString();
        $linhas = [];

        foreach ($atleta->pontuacoes()->with('edicao')->orderByDesc('data')->get() as $pontuacao) {
            $linhas[] = [
                'edicao' => $pontuacao->edicao->numero,
                'data' => $pontuacao->data->toDateString(),
                'colocacao' => $pontuacao->colocacao->label(),
                'colocacaoValor' => $pontuacao->colocacao->value,
                'categoria' => $pontuacao->categoria->label(),
                'pontos' => $pontuacao->pontos,
                'expirada' => ! $this->rankingCalc->vigente($pontuacao->data->toDateString(), $hoje, $rachao->ranking_validade_meses),
            ];
        }

        $partidas = Partida::query()
            ->where(function ($query) use ($atleta): void {
                $query->where('atleta_a_id', $atleta->id)->orWhere('atleta_b_id', $atleta->id);
            })
            ->whereIn('status', [StatusPartida::Encerrada, StatusPartida::Wo])
            ->get();

        return [
            'titulos' => $atleta->pontuacoes()->where('colocacao', Colocacao::Campeao)->count(),
            'vitorias' => $partidas->where('vencedor_id', $atleta->id)->count(),
            'derrotas' => $partidas->where('vencedor_id', '!=', $atleta->id)->count(),
            'linhas' => $linhas,
        ];
    }

    /**
     * @return list<int>
     */
    public function ordemDoGrupo(Grupo $grupo): array
    {
        $grupo->loadMissing('atletas', 'partidas.sets');

        return $this->classificador->ordenar(
            $grupo->atletas->pluck('atleta_id')->all(),
            $this->jogosDoGrupo($grupo),
            $grupo->atletas->pluck('desempate_sorteio', 'atleta_id')->all(),
        );
    }

    public function gruposEncerrados(Edicao $edicao): bool
    {
        $partidas = $edicao->partidas()->where('fase', FasePartida::Grupos)->get();

        return $partidas->isNotEmpty() && $partidas->every(fn (Partida $partida): bool => $partida->vencedor_id !== null);
    }

    public function descreverGrade(Edicao $edicao): ?string
    {
        $confirmados = $this->confirmados($edicao);

        if ($confirmados < 2) {
            return null;
        }

        return $this->formador->descrever($edicao->modelo_grupos->value, $confirmados);
    }

    /**
     * @param  list<StatusEdicao>  $permitidos
     */
    private function exigir(Edicao $edicao, array $permitidos): void
    {
        if (! in_array($edicao->status, $permitidos, true)) {
            throw new RegraDeJogo('Esta edição não está na fase certa para isso.');
        }
    }

    private function confirmados(Edicao $edicao): int
    {
        return $edicao->inscricoes()->where('status', StatusInscricao::Confirmado)->count();
    }

    private function promoverListaEspera(Edicao $edicao, ?int $excetoAtletaId = null): void
    {
        while ($this->confirmados($edicao) < $edicao->max_jogadores) {
            $proxima = Inscricao::query()
                ->where('edicao_id', $edicao->id)
                ->where('status', StatusInscricao::Espera)
                ->when($excetoAtletaId, fn ($query) => $query->where('atleta_id', '!=', $excetoAtletaId))
                ->orderBy('created_at')
                ->orderBy('id')
                ->lockForUpdate()
                ->first();

            if ($proxima === null) {
                return;
            }

            $proxima->update(['status' => StatusInscricao::Confirmado]);
        }
    }

    private function temPlacarGrupo(Edicao $edicao): bool
    {
        return $edicao->partidas()
            ->where('fase', FasePartida::Grupos)
            ->whereNotNull('vencedor_id')
            ->exists();
    }

    private function desfazerGruposSemPlacar(Edicao $edicao): void
    {
        $this->limparGrupos($edicao);

        if (in_array($edicao->status, [StatusEdicao::GruposDefinidos, StatusEdicao::FaseGrupos], true)) {
            $edicao->update(['status' => StatusEdicao::InscricoesFechadas]);
        }
    }

    private function limparGrupos(Edicao $edicao): void
    {
        $edicao->partidas()->where('fase', FasePartida::Grupos)->update([
            'partida_origem_a_id' => null,
            'partida_origem_b_id' => null,
        ]);
        $this->apagarMataMata($edicao);
        $edicao->partidas()->where('fase', FasePartida::Grupos)->delete();
        $edicao->grupos()->delete();
    }

    private function apagarMataMata(Edicao $edicao): void
    {
        $edicao->partidas()->where('fase', '!=', FasePartida::Grupos)->update([
            'partida_origem_a_id' => null,
            'partida_origem_b_id' => null,
        ]);
        $edicao->partidas()->where('fase', '!=', FasePartida::Grupos)->delete();
        $edicao->pontuacoes()->delete();

        if (in_array($edicao->status, [StatusEdicao::MataMata, StatusEdicao::Encerrada], true)) {
            $edicao->update(['status' => StatusEdicao::FaseGrupos]);
        }
    }

    private function tratarAusencia(Edicao $edicao, Atleta $atleta): void
    {
        $vinculo = GrupoAtleta::query()
            ->where('atleta_id', $atleta->id)
            ->whereHas('grupo', fn ($query) => $query->where('edicao_id', $edicao->id))
            ->first();

        if ($vinculo === null) {
            return;
        }

        $grupo = $vinculo->grupo()->with('partidas')->firstOrFail();
        $temPlacar = $grupo->partidas->contains(fn (Partida $partida): bool => $partida->vencedor_id !== null);

        if (! $temPlacar) {
            if ($this->temPlacarGrupo($edicao)) {
                throw new RegraDeJogo('Há placar em outro grupo. Não dá para refazer a grade agora.');
            }

            $this->limparGrupos($edicao);

            if (in_array($edicao->status, [StatusEdicao::GruposDefinidos, StatusEdicao::FaseGrupos], true)) {
                $edicao->update(['status' => StatusEdicao::InscricoesFechadas]);
            }

            return;
        }

        foreach ($grupo->partidas as $partida) {
            if ($partida->status !== StatusPartida::Pendente) {
                continue;
            }

            if ($partida->atleta_a_id !== $atleta->id && $partida->atleta_b_id !== $atleta->id) {
                continue;
            }

            $vencedor = $partida->atleta_a_id === $atleta->id ? $partida->atleta_b_id : $partida->atleta_a_id;
            $partida->update([
                'status' => StatusPartida::Wo,
                'vencedor_id' => $vencedor,
                'sumula_em' => now(),
            ]);
        }

        $this->atualizarClassificacao($grupo->fresh());
    }

    /**
     * @param  Collection<int, Inscricao>  $inscricoes
     * @return list<AtletaSorteio>
     */
    private function atletasParaSorteio(Collection $inscricoes): array
    {
        $porId = [];

        foreach ($this->ranking() as $linha) {
            $porId[$linha->atletaId] = $linha;
        }

        $lista = [];

        foreach ($inscricoes as $inscricao) {
            $linha = $porId[$inscricao->atleta_id] ?? null;
            $lista[] = new AtletaSorteio(
                id: $inscricao->atleta_id,
                nome: $inscricao->atleta->nome,
                soma: $linha?->total,
                maior: $linha->maior ?? 0,
                dataMaisRecente: $linha?->dataMaisRecente,
            );
        }

        return $lista;
    }

    private function criarJogosDeGrupo(Edicao $edicao): void
    {
        foreach ($edicao->grupos()->with('atletas')->orderBy('letra')->get() as $grupo) {
            $ids = $grupo->atletas->pluck('atleta_id')->sort()->values()->all();
            $quantidade = count($ids);

            for ($i = 0; $i < $quantidade; $i++) {
                for ($j = $i + 1; $j < $quantidade; $j++) {
                    Partida::query()->create([
                        'edicao_id' => $edicao->id,
                        'fase' => FasePartida::Grupos,
                        'grupo_id' => $grupo->id,
                        'rodada' => 1,
                        'atleta_a_id' => $ids[$i],
                        'atleta_b_id' => $ids[$j],
                        'status' => StatusPartida::Pendente,
                    ]);
                }
            }
        }
    }

    private function atualizarClassificacao(Grupo $grupo): void
    {
        $grupo->load('atletas', 'partidas.sets');
        $ordem = $this->ordemDoGrupo($grupo);
        $completo = $grupo->partidas->isNotEmpty()
            && $grupo->partidas->every(fn (Partida $partida): bool => $partida->vencedor_id !== null);

        foreach ($grupo->atletas as $vinculo) {
            $lugar = array_search($vinculo->atleta_id, $ordem, true);
            $vinculo->posicao = ($completo && $lugar !== false) ? $lugar + 1 : null;
            $vinculo->save();
        }
    }

    /**
     * @return list<Classificado>
     */
    private function classificados(Edicao $edicao): array
    {
        $lista = [];

        foreach ($edicao->grupos()->with(['atletas', 'partidas.sets'])->orderBy('letra')->get() as $grupo) {
            foreach ($grupo->atletas as $vinculo) {
                if (! in_array($vinculo->posicao, [1, 2], true)) {
                    continue;
                }

                $sets = $this->classificador->campanhaSets($vinculo->atleta_id, $this->jogosDoGrupo($grupo));
                $pontos = $this->classificador->campanhaPontos($vinculo->atleta_id, $this->jogosDoGrupo($grupo));

                $lista[] = new Classificado(
                    grupo: $grupo->letra,
                    posicao: $vinculo->posicao,
                    atletaId: $vinculo->atleta_id,
                    setsGanhos: $sets->ganhos,
                    setsPerdidos: $sets->perdidos,
                    pontosGanhos: $pontos->ganhos,
                    pontosPerdidos: $pontos->perdidos,
                    desempate: $vinculo->desempate_sorteio,
                );
            }
        }

        return $lista;
    }

    /**
     * @return list<JogoGrupo>
     */
    private function jogosDoGrupo(Grupo $grupo): array
    {
        $jogos = [];

        foreach ($grupo->partidas as $partida) {
            $setsA = 0;
            $setsB = 0;
            $pontosA = 0;
            $pontosB = 0;

            foreach ($partida->sets as $set) {
                $pontosA += $set->pontos_a;
                $pontosB += $set->pontos_b;

                if ($set->pontos_a > $set->pontos_b) {
                    $setsA++;
                } else {
                    $setsB++;
                }
            }

            $jogos[] = new JogoGrupo(
                atletaA: (int) $partida->atleta_a_id,
                atletaB: (int) $partida->atleta_b_id,
                vencedor: $partida->vencedor_id,
                wo: $partida->status === StatusPartida::Wo,
                setsA: $setsA,
                setsB: $setsB,
                pontosA: $pontosA,
                pontosB: $pontosB,
            );
        }

        return $jogos;
    }

    private function persistirChave(Edicao $edicao, PreviaChave $previa): void
    {
        $ids = [];

        foreach ($previa->jogos as $jogo) {
            $partida = Partida::query()->create([
                'edicao_id' => $edicao->id,
                'fase' => FasePartida::from($jogo->fase),
                'rodada' => $jogo->rodada,
                'slot' => $jogo->slot,
                'atleta_a_id' => $jogo->atletaAId,
                'atleta_b_id' => $jogo->atletaBId,
                'vencedor_id' => $jogo->vencedorId,
                'status' => $jogo->bye ? StatusPartida::Bye : StatusPartida::Pendente,
                'partida_origem_a_id' => $jogo->rodada > 1 ? $ids[$jogo->rodada - 1][$jogo->slotOrigemA] : null,
                'partida_origem_b_id' => $jogo->rodada > 1 ? $ids[$jogo->rodada - 1][$jogo->slotOrigemB] : null,
            ]);

            $ids[$jogo->rodada][$jogo->slot] = $partida->id;
        }
    }

    private function propagar(Partida $partida): void
    {
        $filhas = Partida::query()
            ->where(function ($query) use ($partida): void {
                $query->where('partida_origem_a_id', $partida->id)
                    ->orWhere('partida_origem_b_id', $partida->id);
            })
            ->get();

        foreach ($filhas as $filha) {
            $mudou = false;

            if ($filha->partida_origem_a_id === $partida->id && $filha->atleta_a_id !== $partida->vencedor_id) {
                $filha->atleta_a_id = $partida->vencedor_id;
                $mudou = true;
            }

            if ($filha->partida_origem_b_id === $partida->id && $filha->atleta_b_id !== $partida->vencedor_id) {
                $filha->atleta_b_id = $partida->vencedor_id;
                $mudou = true;
            }

            if (! $mudou) {
                continue;
            }

            $limpando = in_array($filha->status, [StatusPartida::Encerrada, StatusPartida::Wo], true);

            if ($limpando) {
                $filha->sets()->delete();
                $filha->status = StatusPartida::Pendente;
                $filha->vencedor_id = null;
                $filha->sumula_usuario_id = null;
                $filha->sumula_em = null;
            }

            $filha->save();

            if ($limpando) {
                $this->propagar($filha);
            }
        }
    }

    /**
     * @return array<int, Colocacao>
     */
    private function colocacoes(Edicao $edicao, Partida $final): array
    {
        $mapa = [];
        $mapa[$final->vencedor_id] = Colocacao::Campeao;
        $vice = $final->atleta_a_id === $final->vencedor_id ? $final->atleta_b_id : $final->atleta_a_id;

        if ($vice !== null) {
            $mapa[$vice] = Colocacao::Vice;
        }

        foreach ($edicao->partidas()->where('fase', '!=', FasePartida::Grupos)->get() as $partida) {
            if ($partida->status === StatusPartida::Bye || $partida->vencedor_id === null) {
                continue;
            }

            $perdedor = $partida->atleta_a_id === $partida->vencedor_id ? $partida->atleta_b_id : $partida->atleta_a_id;

            if ($perdedor === null || isset($mapa[$perdedor])) {
                continue;
            }

            $mapa[$perdedor] = match ($partida->fase) {
                FasePartida::Semi => Colocacao::Semi,
                FasePartida::Quartas => Colocacao::Quartas,
                FasePartida::Oitavas => Colocacao::Oitavas,
                FasePartida::Final => Colocacao::Vice,
                default => Colocacao::Grupos,
            };
        }

        foreach ($edicao->grupos()->with('atletas')->get() as $grupo) {
            foreach ($grupo->atletas as $vinculo) {
                if ($vinculo->posicao !== null && $vinculo->posicao > 2 && ! isset($mapa[$vinculo->atleta_id])) {
                    $mapa[$vinculo->atleta_id] = Colocacao::Grupos;
                }
            }
        }

        return $mapa;
    }

    private function vinculo(Edicao $edicao, int $atletaId): GrupoAtleta
    {
        $vinculo = GrupoAtleta::query()
            ->where('atleta_id', $atletaId)
            ->whereHas('grupo', fn ($query) => $query->where('edicao_id', $edicao->id))
            ->first();

        if ($vinculo === null) {
            throw new RegraDeJogo('Atleta fora dos grupos desta edição.');
        }

        return $vinculo;
    }
}
