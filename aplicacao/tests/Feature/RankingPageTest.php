<?php

namespace Tests\Feature;

use App\Enums\Categoria;
use App\Enums\Colocacao;
use App\Enums\ModeloGrupos;
use App\Enums\StatusEdicao;
use App\Models\Atleta;
use App\Models\Edicao;
use App\Models\Pontuacao;
use App\Models\Rachao;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RankingPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_ranking_mostra_podio_e_edicoes_que_entram_na_soma(): void
    {
        $this->travelTo('2026-12-18');

        $ouro = Atleta::factory()->create(['nome' => 'Marina Alves', 'ativo' => true]);
        $prata = Atleta::factory()->create(['nome' => 'Pedro Henrique', 'ativo' => true]);
        $bronze = Atleta::factory()->create(['nome' => 'Camila Rocha', 'ativo' => true]);

        $this->pontuar($ouro, 1, '2026-12-18', 40);
        $this->pontuar($prata, 2, '2026-12-17', 30);
        $this->pontuar($bronze, 3, '2026-12-16', 20);

        for ($semana = 0; $semana < 8; $semana++) {
            $this->pontuar($ouro, 10 + $semana, now()->subWeeks($semana + 1)->toDateString(), 10 + $semana);
        }

        $this->pontuar($ouro, 99, '2026-01-02', 500);

        $admin = Usuario::query()->where('email', 'leobav1988@gmail.com')->firstOrFail();

        $this->actingAs($admin)
            ->get('/admin/ranking')
            ->assertOk()
            ->assertSee('Marina Alves')
            ->assertSee('Pedro Henrique')
            ->assertSee('Camila Rocha')
            ->assertSee('Clique no atleta para ver de quais edições veio cada pontuação.')
            ->assertSee('Edição 1')
            ->assertSee('Edição 17')
            ->assertSee('Edição 99')
            ->assertSee('Na soma')
            ->assertSee('Fora das 8')
            ->assertSee('Expirada')
            ->assertSee('lp-ranking-item ouro', false)
            ->assertSee('lp-ranking-item prata', false)
            ->assertSee('lp-ranking-item bronze', false)
            ->assertSee('lp-edicao soma', false)
            ->assertSee('lp-edicao fora', false)
            ->assertSee('lp-edicao expirada', false);
    }

    public function test_jogador_ve_o_mesmo_ranking_com_as_edicoes(): void
    {
        $this->travelTo('2026-12-18');

        $atleta = Atleta::factory()->create(['nome' => 'Lia Prado', 'ativo' => true]);
        $this->pontuar($atleta, 4, '2026-12-18', 25);

        $jogador = $atleta->usuario()->firstOrFail();

        $this->actingAs($jogador)
            ->get('/jogador/ranking')
            ->assertOk()
            ->assertSee('Lia Prado')
            ->assertSee('Edição 4')
            ->assertSee('Na soma');
    }

    public function test_ranking_escapa_o_nome_do_atleta(): void
    {
        $this->travelTo('2026-12-18');

        $atleta = Atleta::factory()->create([
            'nome' => "O'Reilly <script>alert('xss')</script>",
            'ativo' => true,
        ]);
        $this->pontuar($atleta, 5, '2026-12-18', 15);

        $admin = Usuario::query()->where('email', 'leobav1988@gmail.com')->firstOrFail();

        $this->actingAs($admin)
            ->get('/admin/ranking')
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
