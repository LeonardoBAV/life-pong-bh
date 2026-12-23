<?php

namespace Tests\Feature;

use App\Enums\Categoria;
use App\Enums\Colocacao;
use App\Enums\FasePartida;
use App\Enums\ModeloGrupos;
use App\Enums\StatusEdicao;
use App\Enums\StatusInscricao;
use App\Filament\Jogador\Resources\EdicaoResource\Pages\ViewEdicao as ViewEdicaoJogador;
use App\Filament\Resources\EdicaoResource\Pages\ViewEdicao as ViewEdicaoAdmin;
use App\Models\Atleta;
use App\Models\Edicao;
use App\Models\Partida;
use App\Models\Pontuacao;
use App\Models\Rachao;
use App\Models\Usuario;
use App\Services\CicloEdicao;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PaineisTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_a_home_aponta_os_dois_paineis(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Painel do admin')
            ->assertSee('Painel do atleta')
            ->assertDontSee('href="#ranking"', false)
            ->assertDontSee('href="#eventos"', false)
            ->assertSee('Ranking')
            ->assertSee('Eventos');
    }

    public function test_admin_entra_e_jogador_nao_entra_no_painel_admin(): void
    {
        $admin = Usuario::query()->where('email', 'admin@lifepongbh.com')->firstOrFail();
        $semAtleta = Usuario::factory()->create();
        $comAtleta = Usuario::factory()->create();
        Atleta::factory()->create([
            'usuario_id' => $comAtleta->id,
            'nome' => $comAtleta->name,
            'ativo' => true,
        ]);

        $this->actingAs($admin)->get('/admin')->assertOk();
        $this->actingAs($admin)->get('/jogador')->assertForbidden();

        auth()->logout();
        $this->flushSession();

        $this->actingAs($semAtleta)->get('/admin')->assertForbidden();
        $this->actingAs($semAtleta)->get('/jogador')->assertForbidden();

        $this->actingAs($comAtleta)->get('/admin')->assertForbidden();
        $this->actingAs($comAtleta)->get('/jogador')->assertOk();
    }

    public function test_as_telas_do_rachao_abrem(): void
    {
        $admin = Usuario::query()->where('email', 'admin@lifepongbh.com')->firstOrFail();
        $edicao = app(CicloEdicao::class)->criar([
            'data' => '2026-12-18',
            'max_jogadores' => 16,
            'local' => 'Life Pong',
        ]);

        $atleta = Atleta::factory()->create(['nome' => 'Lia Prado', 'apelido' => 'Lia', 'ativo' => true]);
        app(CicloEdicao::class)->abrirInscricoes($edicao);
        app(CicloEdicao::class)->inscrever($edicao->fresh(), $atleta, StatusInscricao::Confirmado);

        $this->actingAs($admin)
            ->get('/admin/edicoes/'.$edicao->id)
            ->assertOk()
            ->assertSee('Inscrições')
            ->assertSee('Grupos')
            ->assertSee('Draw')
            ->assertSee('Cadastrar atleta')
            ->assertSee('Lia Prado')
            ->assertSee('/admin/atletas/'.$atleta->id);

        $this->actingAs($admin)->get('/admin/ranking')->assertOk();
        $this->actingAs($admin)->get('/admin/configuracao')->assertOk();
        $this->actingAs($admin)->get('/admin/atletas')->assertOk();
        $this->actingAs($admin)->get('/admin/usuarios')->assertOk();
        $this->actingAs($admin)->get('/admin/edicoes')->assertOk()->assertSee('Rachões');

        $jogador = Usuario::factory()->create();
        Atleta::factory()->create([
            'usuario_id' => $jogador->id,
            'nome' => $jogador->name,
            'ativo' => true,
        ]);
        auth()->logout();
        $this->flushSession();

        $this->actingAs($jogador)
            ->get('/jogador/edicoes/'.$edicao->id)
            ->assertOk()
            ->assertSee('Draw')
            ->assertSee('Lia Prado')
            ->assertSee('/jogador/atletas/'.$atleta->id)
            ->assertDontSee('Gerar sorteio')
            ->assertDontSee('Desfazer sorteio')
            ->assertDontSee('Cadastrar atleta')
            ->assertDontSee('Remover selecionados');

        $this->actingAs($jogador)
            ->get('/jogador/atletas/'.$atleta->id)
            ->assertOk()
            ->assertSee('Lia Prado');

        $this->actingAs($jogador)->get('/jogador/edicoes')->assertOk()->assertSee('Rachões');
        $this->actingAs($jogador)->get('/jogador/ranking')->assertOk();
        $this->actingAs($jogador)->get('/jogador/historico')->assertOk()->assertSee('Meu histórico');
    }

    public function test_painel_mostra_horario_da_inscricao(): void
    {
        $this->travelTo('2026-12-18 11:17:00');

        $admin = Usuario::query()->where('email', 'admin@lifepongbh.com')->firstOrFail();
        $edicao = app(CicloEdicao::class)->criar([
            'data' => '2026-12-18',
            'max_jogadores' => 16,
            'local' => 'Life Pong',
        ]);

        $primeiro = Atleta::factory()->create(['nome' => 'Lia Prado', 'apelido' => 'Lia', 'ativo' => true]);
        $segundo = Atleta::factory()->create(['nome' => 'Ana Lima', 'apelido' => 'Ana', 'ativo' => true]);
        app(CicloEdicao::class)->abrirInscricoes($edicao);
        app(CicloEdicao::class)->inscrever($edicao->fresh(), $primeiro, StatusInscricao::Confirmado);

        $this->travelTo('2026-12-18 11:42:00');
        app(CicloEdicao::class)->inscrever($edicao->fresh(), $segundo, StatusInscricao::Confirmado);

        $this->actingAs($admin)
            ->get('/admin/edicoes/'.$edicao->id)
            ->assertOk()
            ->assertSee('Inscrito às')
            ->assertDontSee('<th>Apelido</th>', false)
            ->assertDontSee('18/12/2026 11:17')
            ->assertDontSee('18/12/2026 11:42')
            ->assertSeeInOrder(['Inscrito às', 'Atleta', '11:17', 'Lia Prado', 'Lia', '11:42', 'Ana Lima', 'Ana']);

        $jogador = Usuario::factory()->create();
        Atleta::factory()->create([
            'usuario_id' => $jogador->id,
            'nome' => $jogador->name,
            'ativo' => true,
        ]);
        auth()->logout();
        $this->flushSession();

        $this->actingAs($jogador)
            ->get('/jogador/edicoes/'.$edicao->id)
            ->assertOk()
            ->assertSee('Inscrito às')
            ->assertDontSee('<th>Apelido</th>', false)
            ->assertSee('11:17')
            ->assertSee('11:42')
            ->assertDontSee('18/12/2026 11:17')
            ->assertDontSee('18/12/2026 11:42');
    }

    public function test_visitante_vai_para_o_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/jogador')->assertRedirect('/jogador/login');
    }

    public function test_grupos_mostram_eliminado_na_fase_de_grupos(): void
    {
        [$edicao] = $this->edicaoComGruposEncerrados();
        $jogador = Usuario::factory()->create();
        Atleta::factory()->create([
            'usuario_id' => $jogador->id,
            'nome' => $jogador->name,
            'ativo' => true,
        ]);

        Livewire::actingAs($jogador)
            ->test(ViewEdicaoJogador::class, ['record' => $edicao->id])
            ->call('selecionarAba', 'grupos')
            ->assertSee('Eliminado na fase de grupos')
            ->assertDontSee('fica na fase de grupos');
    }

    public function test_jogador_ve_sumula_destacada_so_nos_proprios_jogos(): void
    {
        $admin = Usuario::query()->where('email', 'admin@lifepongbh.com')->firstOrFail();
        $edicao = $this->edicaoNaFaseDeGrupos();
        $jogador = Usuario::factory()->create();
        $atleta = $edicao->inscricoes()->with('atleta')->firstOrFail()->atleta;
        $atleta->update(['usuario_id' => $jogador->id]);

        $jogoDoJogador = Partida::query()
            ->where('edicao_id', $edicao->id)
            ->where('fase', FasePartida::Grupos)
            ->where(function ($query) use ($atleta): void {
                $query->where('atleta_a_id', $atleta->id)->orWhere('atleta_b_id', $atleta->id);
            })
            ->firstOrFail();
        $jogoDeOutros = Partida::query()
            ->where('edicao_id', $edicao->id)
            ->where('fase', FasePartida::Grupos)
            ->where('atleta_a_id', '!=', $atleta->id)
            ->where('atleta_b_id', '!=', $atleta->id)
            ->firstOrFail();

        Livewire::actingAs($jogador)
            ->test(ViewEdicaoJogador::class, ['record' => $edicao->id])
            ->call('selecionarAba', 'grupos')
            ->assertSeeHtml('class="lp-sumula editavel" wire:click="mountAction(\'sumula\', { partida: '.$jogoDoJogador->id.' })"')
            ->assertSeeHtml('class="lp-sumula" wire:click="mountAction(\'sumula\', { partida: '.$jogoDeOutros->id.' })"');

        Livewire::actingAs($admin)
            ->test(ViewEdicaoAdmin::class, ['record' => $edicao->id])
            ->call('selecionarAba', 'grupos')
            ->assertSeeHtml('class="lp-sumula" wire:click="mountAction(\'sumula\', { partida: '.$jogoDoJogador->id.' })"')
            ->assertDontSeeHtml('lp-sumula editavel');
    }

    public function test_historico_mostra_resumo_e_tabela_das_edicoes(): void
    {
        $this->travelTo('2026-12-18');

        $jogador = Usuario::factory()->create();
        $atleta = Atleta::factory()->create([
            'nome' => 'Ana Lima',
            'usuario_id' => $jogador->id,
            'ativo' => true,
        ]);
        $rachao = Rachao::atual();
        $edicao = Edicao::query()->create([
            'rachao_id' => $rachao->id,
            'numero' => 1,
            'data' => '2026-12-18',
            'max_jogadores' => 8,
            'modelo_grupos' => ModeloGrupos::TriosEDuplas,
            'categoria' => Categoria::Contender,
            'status' => StatusEdicao::Encerrada,
        ]);
        Pontuacao::query()->create([
            'edicao_id' => $edicao->id,
            'atleta_id' => $atleta->id,
            'data' => '2026-12-18',
            'colocacao' => Colocacao::Campeao,
            'categoria' => Categoria::Contender,
            'pontos' => 40,
        ]);
        $antiga = Edicao::query()->create([
            'rachao_id' => $rachao->id,
            'numero' => 2,
            'data' => '2026-01-02',
            'max_jogadores' => 8,
            'modelo_grupos' => ModeloGrupos::TriosEDuplas,
            'categoria' => Categoria::Contender,
            'status' => StatusEdicao::Encerrada,
        ]);
        Pontuacao::query()->create([
            'edicao_id' => $antiga->id,
            'atleta_id' => $atleta->id,
            'data' => '2026-01-02',
            'colocacao' => Colocacao::Vice,
            'categoria' => Categoria::Contender,
            'pontos' => 24,
        ]);

        $this->actingAs($jogador)
            ->get('/jogador/historico')
            ->assertOk()
            ->assertSee('Ana Lima')
            ->assertSee('Títulos')
            ->assertSee('Vitórias')
            ->assertSee('Derrotas')
            ->assertSee('Edição 1')
            ->assertSee('Edição 2')
            ->assertSee('Campeão')
            ->assertSee('Vice')
            ->assertSee('Na soma')
            ->assertSee('Fora da soma')
            ->assertSee('lp-selo campeao', false)
            ->assertSee('lp-selo vice', false);
    }

    /**
     * @return array{0: Edicao}
     */
    private function edicaoComGruposEncerrados(): array
    {
        $admin = Usuario::query()->where('email', 'admin@lifepongbh.com')->firstOrFail();
        $edicao = $this->edicaoNaFaseDeGrupos();

        foreach ($edicao->partidas()->where('fase', FasePartida::Grupos)->get() as $partida) {
            app(CicloEdicao::class)->lancarSumula($admin, $partida, ['sets' => $this->tresAZero()]);
        }

        return [$edicao->fresh()];
    }

    private function edicaoNaFaseDeGrupos(): Edicao
    {
        $ciclo = app(CicloEdicao::class);
        $edicao = $ciclo->criar([
            'data' => '2026-12-18',
            'max_jogadores' => 16,
            'modelo_grupos' => ModeloGrupos::TriosEDuplas,
            'local' => 'Life Pong',
        ]);
        $edicao = $ciclo->abrirInscricoes($edicao);

        foreach (range(1, 6) as $i) {
            $ciclo->inscrever(
                $edicao->fresh(),
                Atleta::factory()->create(['nome' => "Atleta {$i}", 'ativo' => true]),
                StatusInscricao::Confirmado,
            );
        }

        $edicao = $ciclo->sortear($ciclo->fecharInscricoes($edicao->fresh()), 7);
        $edicao = $ciclo->confirmarGrupos($edicao);

        return $ciclo->iniciarFaseGrupos($edicao);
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
}
