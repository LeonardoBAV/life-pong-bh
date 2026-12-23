<?php

namespace Tests\Feature;

use App\Enums\StatusInscricao;
use App\Models\Atleta;
use App\Models\Partida;
use App\Models\Usuario;
use App\Services\CicloEdicao;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EdicaoPublicaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_visitante_ve_inscricoes_grupos_e_draw_sem_acoes_de_edicao(): void
    {
        $admin = Usuario::query()->where('email', 'leobav1988@gmail.com')->firstOrFail();
        $ciclo = app(CicloEdicao::class);
        $edicao = $ciclo->criar([
            'data' => '2026-12-18',
            'max_jogadores' => 8,
            'local' => 'Life Pong',
        ]);
        $ciclo->abrirInscricoes($edicao);

        foreach (['Lia Prado', 'Ana Lima', 'Bruno Costa', 'Caio Dias'] as $nome) {
            $atleta = Atleta::factory()->create([
                'nome' => $nome,
                'apelido' => $nome === 'Lia Prado' ? 'Lili' : null,
                'ativo' => true,
            ]);
            $ciclo->inscrever($edicao->fresh(), $atleta, StatusInscricao::Confirmado);
        }

        $edicao = $ciclo->iniciarFaseGrupos($ciclo->confirmarGrupos($ciclo->sortear($ciclo->fecharInscricoes($edicao->fresh()), 7)));
        $partida = Partida::query()->where('edicao_id', $edicao->id)->firstOrFail();
        $ciclo->lancarSumula($admin, $partida, ['sets' => [
            ['pontos_a' => 11, 'pontos_b' => 5],
            ['pontos_a' => 11, 'pontos_b' => 7],
            ['pontos_a' => 11, 'pontos_b' => 8],
        ]]);

        $this->get('/edicoes/'.$edicao->id)
            ->assertOk()
            ->assertSee('Inscrições')
            ->assertSee('Lia Prado')
            ->assertSee('Lili')
            ->assertSee('Life Pong')
            ->assertDontSee('Cadastrar atleta')
            ->assertDontSee('Remover selecionados')
            ->assertDontSee('Gerar sorteio');

        $this->get('/edicoes/'.$edicao->id.'?aba=grupos')
            ->assertOk()
            ->assertSee('Grupo')
            ->assertSee('Lia Prado')
            ->assertSee('3 - 0')
            ->assertDontSee('Súmula')
            ->assertDontSee('Confirmar grupos');

        $this->get('/edicoes/'.$edicao->id.'?aba=draw')
            ->assertOk()
            ->assertSee('Draw')
            ->assertDontSee('Confirmar chave')
            ->assertDontSee('Súmula');
    }

    public function test_visitante_consulta_historico_publico_do_atleta(): void
    {
        $atleta = Atleta::factory()->create(['nome' => 'Lia Prado', 'ativo' => true]);

        $this->get('/atletas/'.$atleta->id)
            ->assertOk()
            ->assertSee('Lia Prado')
            ->assertSee('Histórico público do atleta no rachão.')
            ->assertDontSee('Editar');
    }

    public function test_visitante_nao_grava_na_edicao_publica(): void
    {
        $edicao = app(CicloEdicao::class)->criar([
            'data' => '2026-12-18',
            'max_jogadores' => 8,
        ]);

        $this->post('/edicoes/'.$edicao->id)->assertMethodNotAllowed();
        $this->put('/edicoes/'.$edicao->id)->assertMethodNotAllowed();
        $this->patch('/edicoes/'.$edicao->id)->assertMethodNotAllowed();
        $this->delete('/edicoes/'.$edicao->id)->assertMethodNotAllowed();
    }

    public function test_edicao_publica_escapa_o_nome_do_atleta(): void
    {
        $ciclo = app(CicloEdicao::class);
        $edicao = $ciclo->criar([
            'data' => '2026-12-18',
            'max_jogadores' => 8,
        ]);
        $ciclo->abrirInscricoes($edicao);
        $atleta = Atleta::factory()->create([
            'nome' => "O'Reilly <script>alert('xss')</script>",
            'ativo' => true,
        ]);
        $ciclo->inscrever($edicao->fresh(), $atleta, StatusInscricao::Confirmado);

        $this->get('/edicoes/'.$edicao->id)
            ->assertOk()
            ->assertSee('O&#039;Reilly &lt;script&gt;alert(&#039;xss&#039;)&lt;/script&gt;', false)
            ->assertDontSee("<script>alert('xss')</script>", false);
    }
}
