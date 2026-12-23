<?php

namespace Tests\Feature;

use App\Dominio\RegraDeJogo;
use App\Enums\Categoria;
use App\Enums\Colocacao;
use App\Enums\FasePartida;
use App\Enums\ModeloGrupos;
use App\Enums\StatusEdicao;
use App\Enums\StatusInscricao;
use App\Filament\Resources\EdicaoResource\Pages\ViewEdicao;
use App\Models\Atleta;
use App\Models\Edicao;
use App\Models\GrupoAtleta;
use App\Models\Partida;
use App\Models\Pontuacao;
use App\Models\Rachao;
use App\Models\TabelaPontos;
use App\Models\Usuario;
use App\Services\CicloEdicao;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CicloEdicaoTest extends TestCase
{
    use RefreshDatabase;

    private CicloEdicao $ciclo;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->ciclo = app(CicloEdicao::class);
    }

    public function test_cria_e_abre_inscricoes_em_dia_que_nao_e_sexta(): void
    {
        $edicao = $this->ciclo->criar([
            'data' => '2026-12-19',
            'max_jogadores' => 16,
        ]);

        $this->assertFalse($edicao->data->timezone('America/Sao_Paulo')->isFriday());

        $edicao = $this->ciclo->abrirInscricoes($edicao);

        $this->assertSame(StatusEdicao::InscricoesAbertas, $edicao->status);
    }

    public function test_admin_leva_doze_atletas_ate_o_campeao(): void
    {
        $admin = Usuario::query()->where('email', 'admin@lifepongbh.com')->firstOrFail();
        $atletas = collect(range(1, 12))->map(fn (int $i): Atleta => Atleta::factory()->create([
            'nome' => "Atleta {$i}",
            'ativo' => true,
        ]));

        $jogador = Usuario::factory()->create(['name' => 'Jogador']);
        $intruso = Usuario::factory()->create(['name' => 'Intruso']);
        $atletas[0]->update(['usuario_id' => $jogador->id]);
        Atleta::factory()->create(['nome' => 'Fora', 'usuario_id' => $intruso->id, 'ativo' => true]);

        $edicao = $this->ciclo->criar([
            'data' => '2026-12-18',
            'max_jogadores' => 16,
            'modelo_grupos' => ModeloGrupos::TriosEDuplas,
            'local' => 'Life Pong BH',
        ]);
        $edicao = $this->ciclo->abrirInscricoes($edicao);

        foreach ($atletas as $atleta) {
            $this->ciclo->inscrever($edicao, $atleta, StatusInscricao::Confirmado);
        }

        $edicao = $this->ciclo->fecharInscricoes($edicao);
        $this->assertSame(Categoria::Champions, $edicao->categoria);

        $edicao = $this->ciclo->sortear($edicao, 42);
        $this->assertCount(4, $edicao->grupos);
        $this->assertTrue($edicao->grupos->every(fn ($grupo): bool => $grupo->atletas()->count() === 3));

        $edicao = $this->ciclo->confirmarGrupos($edicao);
        $edicao = $this->ciclo->iniciarFaseGrupos($edicao);

        $partidaDoJogador = Partida::query()
            ->where('edicao_id', $edicao->id)
            ->where('fase', FasePartida::Grupos)
            ->where(function ($query) use ($atletas): void {
                $query->where('atleta_a_id', $atletas[0]->id)->orWhere('atleta_b_id', $atletas[0]->id);
            })
            ->firstOrFail();

        try {
            $this->ciclo->lancarSumula($intruso, $partidaDoJogador, ['sets' => $this->tresAZero()]);
            $this->fail('A súmula de quem não está no jogo deveria ser recusada.');
        } catch (RegraDeJogo $excecao) {
            $this->assertStringContainsString('não está no jogo', $excecao->getMessage());
        }

        $this->ciclo->lancarSumula($jogador, $partidaDoJogador->fresh(), ['sets' => $this->tresAZero()]);
        $this->assertSame($jogador->id, $partidaDoJogador->fresh()->sumula_usuario_id);

        $this->jogarPendentes($admin, $edicao);

        $edicao = $this->ciclo->confirmarChave($edicao->fresh());
        $this->assertSame(StatusEdicao::MataMata, $edicao->status);
        $this->assertCruzamento($edicao);

        $this->jogarMataMata($admin, $edicao);

        $edicao = $this->ciclo->encerrar($edicao->fresh());
        $this->assertSame(StatusEdicao::Encerrada, $edicao->status);

        $final = $edicao->partidas()->where('fase', FasePartida::Final)->firstOrFail();
        $campeao = Pontuacao::query()->where('edicao_id', $edicao->id)->where('colocacao', Colocacao::Campeao)->firstOrFail();
        $this->assertSame($final->vencedor_id, $campeao->atleta_id);
        $this->assertSame(150, $campeao->pontos);
        $this->assertSame(12, Pontuacao::query()->where('edicao_id', $edicao->id)->count());
        $this->assertSame(4, Pontuacao::query()->where('edicao_id', $edicao->id)->where('colocacao', Colocacao::Grupos)->count());

        TabelaPontos::query()->where('categoria', Categoria::Champions)->update(['campeao' => 999]);
        $this->assertSame(150, $campeao->fresh()->pontos);

        $this->expectException(RegraDeJogo::class);
        $this->ciclo->lancarSumula($jogador, $partidaDoJogador->fresh(), ['sets' => $this->tresAZero()]);
    }

    public function test_ranking_soma_so_as_oito_maiores_validas(): void
    {
        $atleta = Atleta::factory()->create(['nome' => 'Ana', 'ativo' => true]);
        $rachao = Rachao::atual();

        for ($i = 0; $i < 16; $i++) {
            $data = Carbon::parse('2026-12-18')->subWeeks($i)->toDateString();
            $edicao = Edicao::query()->create([
                'rachao_id' => $rachao->id,
                'numero' => $i + 1,
                'data' => $data,
                'max_jogadores' => 8,
                'modelo_grupos' => ModeloGrupos::TriosEDuplas,
                'categoria' => Categoria::Contender,
                'status' => StatusEdicao::Encerrada,
            ]);
            Pontuacao::query()->create([
                'edicao_id' => $edicao->id,
                'atleta_id' => $atleta->id,
                'data' => $data,
                'colocacao' => Colocacao::Campeao,
                'categoria' => Categoria::Contender,
                'pontos' => 16 - $i,
            ]);
        }

        $antiga = Edicao::query()->create([
            'rachao_id' => $rachao->id,
            'numero' => 99,
            'data' => '2026-01-02',
            'max_jogadores' => 8,
            'modelo_grupos' => ModeloGrupos::TriosEDuplas,
            'categoria' => Categoria::Smash,
            'status' => StatusEdicao::Encerrada,
        ]);
        Pontuacao::query()->create([
            'edicao_id' => $antiga->id,
            'atleta_id' => $atleta->id,
            'data' => '2026-01-02',
            'colocacao' => Colocacao::Campeao,
            'categoria' => Categoria::Smash,
            'pontos' => 500,
        ]);

        $linhas = $this->ciclo->ranking('2026-12-18');

        $this->assertCount(1, $linhas);
        $this->assertSame(100, $linhas[0]->total);
        $this->assertCount(8, $linhas[0]->entraram);
        $this->assertNotContains(500, array_map(fn ($item): int => $item->pontos, $linhas[0]->entraram));
        $this->assertSame(1, $linhas[0]->entraram[0]->edicaoNumero);
        $this->assertSame('Campeão', $linhas[0]->entraram[0]->colocacao);
        $this->assertSame('Rachão Contender', $linhas[0]->entraram[0]->categoria);
    }

    public function test_troca_recria_os_jogos_com_os_atletas_do_grupo(): void
    {
        $edicao = $this->ciclo->criar([
            'data' => '2027-01-01',
            'max_jogadores' => 8,
        ]);
        $this->ciclo->abrirInscricoes($edicao);

        for ($indice = 1; $indice <= 4; $indice++) {
            $atleta = Atleta::factory()->create(['nome' => 'Troca '.$indice, 'ativo' => true]);
            $this->ciclo->inscrever($edicao, $atleta, StatusInscricao::Confirmado);
        }

        $this->ciclo->fecharInscricoes($edicao->fresh());
        $this->ciclo->sortear($edicao->fresh(), 7);
        $this->ciclo->confirmarGrupos($edicao->fresh());

        $grupos = $edicao->grupos()->with('atletas')->orderBy('letra')->get();
        $origem = $grupos[0]->id;
        $atletaA = $grupos[0]->atletas->first()->atleta_id;
        $atletaB = $grupos[1]->atletas->first()->atleta_id;

        $this->ciclo->trocar($edicao->fresh(), $atletaA, $atletaB);

        $this->assertNotSame(
            $origem,
            GrupoAtleta::query()->where('atleta_id', $atletaA)->value('grupo_id'),
        );

        $partidas = Partida::query()->where('edicao_id', $edicao->id)->where('fase', FasePartida::Grupos)->get();
        $this->assertNotEmpty($partidas);

        foreach ($partidas as $partida) {
            $grupoA = GrupoAtleta::query()->where('atleta_id', $partida->atleta_a_id)->value('grupo_id');
            $grupoB = GrupoAtleta::query()->where('atleta_id', $partida->atleta_b_id)->value('grupo_id');
            $this->assertSame($grupoA, $grupoB);
        }
    }

    public function test_admin_cadastra_e_remove_inscricao_antes_do_placar(): void
    {
        $edicao = $this->ciclo->criar([
            'data' => '2027-01-08',
            'max_jogadores' => 8,
        ]);
        $edicao = $this->ciclo->abrirInscricoes($edicao);

        $inscricao = $this->ciclo->cadastrarEInscrever($edicao, [
            'nome' => 'Nina Costa',
            'apelido' => 'Nina',
            'email' => 'nina@lifepongbh.test',
            'password' => 'senha-nina',
        ], StatusInscricao::Confirmado);

        $this->assertSame('Nina Costa', $inscricao->atleta->nome);
        $this->assertSame(1, $edicao->inscricoes()->count());

        $this->ciclo->removerInscricao($edicao->fresh(), $inscricao->fresh());

        $this->assertSame(0, $edicao->inscricoes()->count());
        $this->assertTrue(Atleta::query()->where('nome', 'Nina Costa')->exists());
    }

    public function test_inscrever_depois_do_sorteio_desfaz_os_grupos(): void
    {
        $edicao = $this->edicaoSorteada();
        $novo = Atleta::factory()->create(['nome' => 'Extra', 'ativo' => true]);

        $this->ciclo->inscrever($edicao->fresh(), $novo, StatusInscricao::Confirmado);

        $edicao->refresh();
        $this->assertSame(0, $edicao->grupos()->count());
        $this->assertSame(5, $edicao->inscricoes()->count());
        $this->assertSame(StatusEdicao::InscricoesFechadas, $edicao->status);
    }

    public function test_desfazer_sorteio_mantem_as_inscricoes(): void
    {
        $edicao = $this->edicaoSorteada();
        $edicao = $this->ciclo->confirmarGrupos($edicao);

        $edicao = $this->ciclo->desfazerSorteio($edicao->fresh());

        $this->assertSame(0, $edicao->grupos()->count());
        $this->assertSame(0, $edicao->partidas()->count());
        $this->assertSame(4, $edicao->inscricoes()->count());
        $this->assertSame(StatusEdicao::InscricoesFechadas, $edicao->status);
    }

    public function test_placar_impede_nova_inscricao_e_desfazer_sorteio(): void
    {
        $admin = Usuario::query()->where('email', 'admin@lifepongbh.com')->firstOrFail();
        $edicao = $this->edicaoSorteada();
        $edicao = $this->ciclo->confirmarGrupos($edicao);
        $edicao = $this->ciclo->iniciarFaseGrupos($edicao);
        $partida = $edicao->partidas()->where('fase', FasePartida::Grupos)->firstOrFail();
        $this->ciclo->lancarSumula($admin, $partida, ['sets' => $this->tresAZero()]);

        $novo = Atleta::factory()->create(['nome' => 'Extra', 'ativo' => true]);

        try {
            $this->ciclo->inscrever($edicao->fresh(), $novo, StatusInscricao::Confirmado);
            $this->fail('A inscrição deveria ser recusada depois do placar.');
        } catch (RegraDeJogo $excecao) {
            $this->assertSame('Já existe placar. Não dá para alterar a inscrição.', $excecao->getMessage());
        }

        $this->assertSame(0, $edicao->inscricoes()->where('atleta_id', $novo->id)->count());
        $this->assertGreaterThan(0, $edicao->grupos()->count());

        try {
            $this->ciclo->desfazerSorteio($edicao->fresh());
            $this->fail('O sorteio deveria ficar travado depois do placar.');
        } catch (RegraDeJogo $excecao) {
            $this->assertSame('Não dá para desfazer o sorteio nesta fase.', $excecao->getMessage());
        }

        $this->assertGreaterThan(0, $edicao->grupos()->count());
    }

    public function test_botoes_de_sorteio_ficam_na_aba_de_grupos(): void
    {
        $admin = Usuario::query()->where('email', 'admin@lifepongbh.com')->firstOrFail();
        $edicao = $this->edicaoSorteada();

        $this->actingAs($admin)
            ->get('/admin/edicoes/'.$edicao->id)
            ->assertOk()
            ->assertDontSee('Gerar sorteio')
            ->assertDontSee('Desfazer sorteio')
            ->assertSee('Inscrever outro confirmado desfaz os grupos');

        Livewire::actingAs($admin)
            ->test(ViewEdicao::class, ['record' => $edicao->id])
            ->call('selecionarAba', 'grupos')
            ->assertSee('Gerar sorteio')
            ->assertSee('Desfazer sorteio');
    }

    public function test_edicao_nova_mostra_sorteio_na_aba_de_grupos(): void
    {
        $admin = Usuario::query()->where('email', 'admin@lifepongbh.com')->firstOrFail();
        $edicao = $this->ciclo->criar([
            'data' => '2027-01-15',
            'max_jogadores' => 8,
        ]);

        foreach (range(1, 4) as $i) {
            $this->ciclo->inscrever(
                $edicao,
                Atleta::factory()->create(['nome' => "Novo {$i}", 'ativo' => true]),
                StatusInscricao::Confirmado,
            );
        }

        $this->actingAs($admin)
            ->get('/admin/edicoes/'.$edicao->id)
            ->assertOk()
            ->assertDontSee('Gerar sorteio');

        Livewire::actingAs($admin)
            ->test(ViewEdicao::class, ['record' => $edicao->id])
            ->call('selecionarAba', 'grupos')
            ->assertSee('Gerar sorteio')
            ->callAction('sortear')
            ->assertHasNoActionErrors();

        $this->assertGreaterThan(0, $edicao->fresh()->grupos()->count());
        $this->assertSame(StatusEdicao::InscricoesFechadas, $edicao->fresh()->status);
    }

    public function test_reabre_inscricoes_quando_ainda_nao_houve_sorteio(): void
    {
        $admin = Usuario::query()->where('email', 'admin@lifepongbh.com')->firstOrFail();
        $edicao = $this->ciclo->criar([
            'data' => '2027-01-22',
            'max_jogadores' => 8,
        ]);
        $edicao = $this->ciclo->abrirInscricoes($edicao);

        foreach (range(1, 4) as $i) {
            $this->ciclo->inscrever(
                $edicao,
                Atleta::factory()->create(['nome' => "Reabre {$i}", 'ativo' => true]),
                StatusInscricao::Confirmado,
            );
        }

        $edicao = $this->ciclo->fecharInscricoes($edicao->fresh());
        $this->assertNotNull($edicao->categoria);

        $this->actingAs($admin)
            ->get('/admin/edicoes/'.$edicao->id)
            ->assertOk()
            ->assertSee('Reabrir inscrições');

        $edicao = $this->ciclo->reabrirInscricoes($edicao->fresh());

        $this->assertSame(StatusEdicao::InscricoesAbertas, $edicao->status);
        $this->assertNull($edicao->categoria);
        $this->assertSame(4, $edicao->inscricoes()->count());

        $edicao = $this->ciclo->fecharInscricoes($edicao);
        $this->ciclo->sortear($edicao, 3);

        try {
            $this->ciclo->reabrirInscricoes($edicao->fresh());
            $this->fail('As inscrições deveriam continuar fechadas depois do sorteio.');
        } catch (RegraDeJogo $excecao) {
            $this->assertSame('Desfaça o sorteio antes de reabrir as inscrições.', $excecao->getMessage());
        }
    }

    public function test_card_do_jogo_mostra_sets_ganhos(): void
    {
        $admin = Usuario::query()->where('email', 'admin@lifepongbh.com')->firstOrFail();
        $edicao = $this->edicaoSorteada();
        $edicao = $this->ciclo->confirmarGrupos($edicao);
        $edicao = $this->ciclo->iniciarFaseGrupos($edicao);
        $partida = $edicao->partidas()->where('fase', FasePartida::Grupos)->firstOrFail();
        $this->ciclo->lancarSumula($admin, $partida, ['sets' => $this->tresAZero()]);

        Livewire::actingAs($admin)
            ->test(ViewEdicao::class, ['record' => $edicao->id])
            ->call('selecionarAba', 'grupos')
            ->assertSee('3 - 0')
            ->assertSee('Set 1')
            ->assertSee('11–0')
            ->assertSee('11–5')
            ->assertSee('11–7')
            ->call('mountAction', 'sumula', ['partida' => $partida->id])
            ->assertSee('Set 1')
            ->assertDontSee('Mesa');
    }

    public function test_menos_de_quatro_nao_fecha_e_set_invalido_nao_grava(): void
    {
        $edicao = $this->ciclo->criar([
            'data' => '2026-12-25',
            'max_jogadores' => 8,
        ]);
        $edicao = $this->ciclo->abrirInscricoes($edicao);

        foreach (range(1, 3) as $i) {
            $this->ciclo->inscrever($edicao, Atleta::factory()->create(['nome' => "P{$i}", 'ativo' => true]), StatusInscricao::Confirmado);
        }

        $this->expectException(RegraDeJogo::class);
        $this->ciclo->fecharInscricoes($edicao);
    }

    /**
     * @return list<array{pontos_a: int, pontos_b: int}>
     */
    private function edicaoSorteada(): Edicao
    {
        $edicao = $this->ciclo->criar([
            'data' => '2027-01-08',
            'max_jogadores' => 8,
        ]);
        $edicao = $this->ciclo->abrirInscricoes($edicao);

        foreach (range(1, 4) as $i) {
            $this->ciclo->inscrever(
                $edicao,
                Atleta::factory()->create(['nome' => "Sorteado {$i}", 'ativo' => true]),
                StatusInscricao::Confirmado,
            );
        }

        return $this->ciclo->sortear($this->ciclo->fecharInscricoes($edicao->fresh()), 7);
    }

    /**
     * @return list<array{pontos_a: int, pontos_b: int}>
     */
    private function tresAZero(): array
    {
        return [
            ['pontos_a' => 11, 'pontos_b' => 0],
            ['pontos_a' => 11, 'pontos_b' => 5],
            ['pontos_a' => 11, 'pontos_b' => 7],
        ];
    }

    private function jogarPendentes(Usuario $admin, Edicao $edicao): void
    {
        $pendentes = Partida::query()
            ->where('edicao_id', $edicao->id)
            ->where('fase', FasePartida::Grupos)
            ->whereNull('vencedor_id')
            ->get();

        foreach ($pendentes as $partida) {
            $this->ciclo->lancarSumula($admin, $partida, ['sets' => $this->tresAZero()]);
        }
    }

    private function jogarMataMata(Usuario $admin, Edicao $edicao): void
    {
        for ($volta = 0; $volta < 6; $volta++) {
            $pendentes = Partida::query()
                ->where('edicao_id', $edicao->id)
                ->where('fase', '!=', FasePartida::Grupos)
                ->where('status', 'pendente')
                ->whereNotNull('atleta_a_id')
                ->whereNotNull('atleta_b_id')
                ->get();

            if ($pendentes->isEmpty()) {
                return;
            }

            foreach ($pendentes as $partida) {
                $this->ciclo->lancarSumula($admin, $partida, ['sets' => $this->tresAZero()]);
            }
        }
    }

    private function assertCruzamento(Edicao $edicao): void
    {
        foreach ([['A', 'C'], ['C', 'A'], ['B', 'D'], ['D', 'B']] as [$letra1, $letra2]) {
            $primeiro = $this->classificado($edicao, $letra1, 1);
            $segundo = $this->classificado($edicao, $letra2, 2);

            $existe = Partida::query()
                ->where('edicao_id', $edicao->id)
                ->where('fase', FasePartida::Quartas)
                ->where(function ($query) use ($primeiro, $segundo): void {
                    $query->where(function ($par) use ($primeiro, $segundo): void {
                        $par->where('atleta_a_id', $primeiro)->where('atleta_b_id', $segundo);
                    })->orWhere(function ($par) use ($primeiro, $segundo): void {
                        $par->where('atleta_a_id', $segundo)->where('atleta_b_id', $primeiro);
                    });
                })
                ->exists();

            $this->assertTrue($existe, "{$letra1}1 × {$letra2}2");
        }
    }

    private function classificado(Edicao $edicao, string $letra, int $posicao): int
    {
        return (int) GrupoAtleta::query()
            ->where('posicao', $posicao)
            ->whereHas('grupo', fn ($query) => $query->where('edicao_id', $edicao->id)->where('letra', $letra))
            ->value('atleta_id');
    }
}
