<?php

namespace Tests\Feature;

use App\Enums\Categoria;
use App\Enums\Colocacao;
use App\Enums\ModeloGrupos;
use App\Enums\StatusEdicao;
use App\Enums\StatusInscricao;
use App\Models\Atleta;
use App\Models\Edicao;
use App\Models\Pontuacao;
use App\Models\Rachao;
use App\Services\CicloEdicao;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LandingPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_home_mostra_top5_ranking_e_eventos_para_visitante(): void
    {
        $this->travelTo('2026-12-18');

        $nomes = ['Marina Alves', 'Pedro Henrique', 'Camila Rocha', 'Lia Prado', 'Ana Lima', 'Bruno Costa'];

        foreach ($nomes as $indice => $nome) {
            $atleta = Atleta::factory()->create(['nome' => $nome, 'ativo' => true]);
            $this->pontuar($atleta, $indice + 1, now()->subWeeks($indice)->toDateString(), 60 - ($indice * 5));
        }

        $this->get('/')
            ->assertOk()
            ->assertSee('Ranking do rachão e as edições da sexta')
            ->assertSee('Marina Alves')
            ->assertSee('Pedro Henrique')
            ->assertSee('Camila Rocha')
            ->assertSee('Lia Prado')
            ->assertSee('Ana Lima')
            ->assertSee('Bruno Costa')
            ->assertSee('Painel do admin')
            ->assertSee('Painel do atleta')
            ->assertDontSee('href="#ranking"', false)
            ->assertDontSee('href="#eventos"', false)
            ->assertSee('Ver edição 1')
            ->assertSee('lp-top-card ouro', false)
            ->assertDontSee('Cadastrar atleta')
            ->assertDontSee('Gerar sorteio');
    }

    public function test_ranking_da_home_pagina_depois_do_decimo(): void
    {
        $this->travelTo('2026-12-18');

        for ($i = 1; $i <= 11; $i++) {
            $atleta = Atleta::factory()->create(['nome' => 'Rankeado '.str_pad((string) $i, 2, '0', STR_PAD_LEFT), 'ativo' => true]);
            $this->pontuar($atleta, $i, now()->subWeeks($i)->toDateString(), 80 - $i);
        }

        $this->get('/')
            ->assertOk()
            ->assertSee('Rankeado 01')
            ->assertSee('Rankeado 10')
            ->assertDontSee('Rankeado 11')
            ->assertSee('Página 1 de 2');

        $this->get('/?ranking=2')
            ->assertOk()
            ->assertSee('Rankeado 01')
            ->assertSee('Rankeado 11')
            ->assertSee('11º')
            ->assertSee('Página 2 de 2');
    }

    public function test_eventos_da_home_paginam_de_cinco_em_cinco(): void
    {
        $sextas = ['2026-11-06', '2026-11-13', '2026-11-20', '2026-11-27', '2026-12-04', '2026-12-11'];

        foreach ($sextas as $indice => $data) {
            Edicao::query()->create([
                'rachao_id' => Rachao::atual()->id,
                'numero' => $indice + 1,
                'data' => $data,
                'max_jogadores' => 8,
                'modelo_grupos' => ModeloGrupos::TriosEDuplas,
                'status' => StatusEdicao::InscricoesAbertas,
            ]);
        }

        $this->get('/')
            ->assertOk()
            ->assertSee('Ver edição 6')
            ->assertSee('Ver edição 2')
            ->assertDontSee('Ver edição 1')
            ->assertSee('Página 1 de 2');

        $this->get('/?eventos=2')
            ->assertOk()
            ->assertSee('Ver edição 1')
            ->assertDontSee('Ver edição 6')
            ->assertSee('Página 2 de 2');
    }

    public function test_tabela_de_eventos_mostra_total_de_participantes_em_badge(): void
    {
        $ciclo = app(CicloEdicao::class);
        $edicao = $ciclo->criar([
            'data' => '2026-12-18',
            'max_jogadores' => 8,
        ]);
        $ciclo->abrirInscricoes($edicao);

        foreach (['Lia Prado', 'Ana Lima', 'Bruno Costa'] as $nome) {
            $atleta = Atleta::factory()->create(['nome' => $nome, 'ativo' => true]);
            $ciclo->inscrever($edicao->fresh(), $atleta, StatusInscricao::Confirmado);
        }

        $ausente = Atleta::factory()->create(['nome' => 'Caio Dias', 'ativo' => true]);
        $ciclo->inscrever($edicao->fresh(), $ausente, StatusInscricao::Ausente);

        $this->get('/')
            ->assertOk()
            ->assertSee('Participantes')
            ->assertSee('<span class="lp-selo">3</span>', false)
            ->assertDontSee('<span class="lp-selo">4</span>', false);
    }

    public function test_home_escapa_o_nome_do_atleta(): void
    {
        $this->travelTo('2026-12-18');

        $atleta = Atleta::factory()->create([
            'nome' => "O'Reilly <script>alert('xss')</script>",
            'ativo' => true,
        ]);
        $this->pontuar($atleta, 1, '2026-12-18', 15);

        $this->get('/')
            ->assertOk()
            ->assertSee('O&#039;Reilly &lt;script&gt;alert(&#039;xss&#039;)&lt;/script&gt;', false)
            ->assertDontSee("<script>alert('xss')</script>", false);
    }

    private function pontuar(Atleta $atleta, int $numero, string $data, int $pontos): void
    {
        $edicao = Edicao::query()->create([
            'rachao_id' => Rachao::atual()->id,
            'numero' => $numero,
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
            'pontos' => $pontos,
        ]);
    }
}
