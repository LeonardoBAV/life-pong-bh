<?php

namespace Tests\Feature;

use App\Enums\FasePartida;
use App\Enums\ModeloGrupos;
use App\Enums\StatusEdicao;
use App\Enums\StatusInscricao;
use App\Filament\Jogador\Pages\Dashboard;
use App\Models\Atleta;
use App\Models\Edicao;
use App\Models\Partida;
use App\Models\Rachao;
use App\Models\Usuario;
use App\Services\CicloEdicao;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardJogadorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_jogador_ve_somente_as_proprias_sumulas_do_torneio_do_dia(): void
    {
        $this->travelTo('2026-12-18 19:00:00');

        $edicao = $this->edicaoNaFaseDeGrupos('2026-12-18');
        $jogador = Usuario::factory()->create();
        $atleta = $edicao->inscricoes()->with('atleta')->firstOrFail()->atleta;
        $atleta->update(['usuario_id' => $jogador->id]);

        $jogosDoJogador = Partida::query()
            ->where('edicao_id', $edicao->id)
            ->where('fase', FasePartida::Grupos)
            ->where(function ($query) use ($atleta): void {
                $query->where('atleta_a_id', $atleta->id)->orWhere('atleta_b_id', $atleta->id);
            })
            ->get();
        $jogoDeOutros = Partida::query()
            ->where('edicao_id', $edicao->id)
            ->where('fase', FasePartida::Grupos)
            ->where('atleta_a_id', '!=', $atleta->id)
            ->where('atleta_b_id', '!=', $atleta->id)
            ->firstOrFail();

        $resposta = $this->actingAs($jogador)
            ->get('/jogador')
            ->assertOk()
            ->assertSee($edicao->titulo())
            ->assertSee('Seus jogos')
            ->assertSee('Súmula')
            ->assertSee('Abrir edição completa')
            ->assertSee('/jogador/edicoes/'.$edicao->id)
            ->assertDontSeeHtml('wire:click="mountAction(\'sumula\', { partida: '.$jogoDeOutros->id.' })"');

        foreach ($jogosDoJogador as $jogoDoJogador) {
            $resposta->assertSeeHtml('class="lp-sumula editavel" wire:click="mountAction(\'sumula\', { partida: '.$jogoDoJogador->id.' })"');
        }
    }

    public function test_jogador_fora_do_torneio_nao_ve_sumulas_dos_outros(): void
    {
        $this->travelTo('2026-12-18 19:00:00');

        $this->edicaoNaFaseDeGrupos('2026-12-18');
        $jogador = Usuario::factory()->create();
        Atleta::factory()->create([
            'usuario_id' => $jogador->id,
            'nome' => $jogador->name,
            'ativo' => true,
        ]);

        $this->actingAs($jogador)
            ->get('/jogador')
            ->assertOk()
            ->assertSee('Você não está inscrito no torneio de hoje.')
            ->assertDontSee('wire:click="mountAction(\'sumula\'', false);
    }

    public function test_jogador_abre_sumula_pelo_atalho_do_torneio_do_dia(): void
    {
        $this->travelTo('2026-12-18 19:00:00');

        $edicao = $this->edicaoNaFaseDeGrupos('2026-12-18');
        $jogador = Usuario::factory()->create();
        $atleta = $edicao->inscricoes()->with('atleta')->firstOrFail()->atleta;
        $atleta->update(['usuario_id' => $jogador->id]);
        $partida = Partida::query()
            ->with(['atletaA', 'atletaB'])
            ->where('edicao_id', $edicao->id)
            ->where('fase', FasePartida::Grupos)
            ->where(function ($query) use ($atleta): void {
                $query->where('atleta_a_id', $atleta->id)->orWhere('atleta_b_id', $atleta->id);
            })
            ->firstOrFail();

        Filament::setCurrentPanel('jogador');

        Livewire::actingAs($jogador)
            ->test(Dashboard::class)
            ->call('mountAction', 'sumula', ['partida' => $partida->id])
            ->assertActionMounted('sumula')
            ->assertMountedActionModalSee('Set 1')
            ->assertMountedActionModalSee($partida->atletaA->nomeNaSumula())
            ->assertMountedActionModalSee($partida->atletaB->nomeNaSumula());
    }

    public function test_dashboard_ignora_torneio_de_outro_dia(): void
    {
        $this->travelTo('2026-12-18 19:00:00');

        $this->edicaoNaFaseDeGrupos('2026-12-11');
        $jogador = Usuario::factory()->create();
        Atleta::factory()->create([
            'usuario_id' => $jogador->id,
            'nome' => $jogador->name,
            'ativo' => true,
        ]);

        $this->actingAs($jogador)
            ->get('/jogador')
            ->assertOk()
            ->assertSee('Não há torneio hoje.')
            ->assertDontSee('wire:click="mountAction(\'sumula\'', false);
    }

    public function test_jogador_cancela_inscricao_pelo_dashboard(): void
    {
        $this->travelTo('2026-12-18 19:00:00');

        $ciclo = app(CicloEdicao::class);
        $edicao = $ciclo->abrirInscricoes($ciclo->criar([
            'data' => '2026-12-18',
            'max_jogadores' => 8,
            'local' => 'Life Pong',
        ]));
        $jogador = Usuario::factory()->create();
        $atleta = Atleta::factory()->create([
            'usuario_id' => $jogador->id,
            'nome' => $jogador->name,
            'ativo' => true,
        ]);
        $ciclo->inscreverJogador($edicao->fresh(), $atleta);

        Filament::setCurrentPanel('jogador');

        Livewire::actingAs($jogador)
            ->test(Dashboard::class)
            ->assertSee('Suas inscrições')
            ->assertSee('Cancelar inscrição')
            ->call('mountAction', 'cancelarInscricao', ['edicao' => $edicao->id])
            ->call('callMountedAction')
            ->assertHasNoActionErrors();

        $this->assertSame(0, $edicao->inscricoes()->where('atleta_id', $atleta->id)->count());
    }

    public function test_dashboard_avisa_quando_sumulas_ainda_nao_comecaram(): void
    {
        $this->travelTo('2026-12-18 19:00:00');

        $ciclo = app(CicloEdicao::class);
        $edicao = $ciclo->criar([
            'data' => '2026-12-18',
            'max_jogadores' => 8,
            'local' => 'Life Pong',
        ]);
        $ciclo->abrirInscricoes($edicao);
        $jogador = Usuario::factory()->create();
        $atleta = Atleta::factory()->create([
            'usuario_id' => $jogador->id,
            'nome' => $jogador->name,
            'ativo' => true,
        ]);
        $ciclo->inscrever($edicao->fresh(), $atleta, StatusInscricao::Confirmado);

        $this->actingAs($jogador)
            ->get('/jogador')
            ->assertOk()
            ->assertSee($edicao->fresh()->titulo())
            ->assertSee('As súmulas aparecem quando a fase de grupos começa.')
            ->assertDontSee('wire:click="mountAction(\'sumula\'', false);
    }

    public function test_edicao_cancelada_nao_vira_torneio_do_dia(): void
    {
        $this->travelTo('2026-12-18 19:00:00');

        Edicao::query()->create([
            'rachao_id' => Rachao::atual()->id,
            'numero' => 1,
            'data' => '2026-12-18',
            'max_jogadores' => 8,
            'modelo_grupos' => ModeloGrupos::TriosEDuplas,
            'status' => StatusEdicao::Cancelada,
        ]);

        $this->assertNull(Edicao::doDia());
    }

    private function edicaoNaFaseDeGrupos(string $data): Edicao
    {
        $ciclo = app(CicloEdicao::class);
        $edicao = $ciclo->criar([
            'data' => $data,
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
}
