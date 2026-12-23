<?php

namespace Tests\Feature;

use App\Enums\StatusInscricao;
use App\Models\Atleta;
use App\Models\Edicao;
use App\Models\Usuario;
use App\Services\CicloEdicao;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InscricaoPublicaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_visitante_ve_botao_inscrever_na_edicao_aberta(): void
    {
        $edicao = $this->edicaoAberta();

        $this->get('/edicoes/'.$edicao->id)
            ->assertOk()
            ->assertSee('Inscrever')
            ->assertSee('4 vagas restantes');
    }

    public function test_visitante_que_pede_inscricao_vai_para_o_login(): void
    {
        $edicao = $this->edicaoAberta();

        $this->post('/edicoes/'.$edicao->id.'/inscricao')
            ->assertRedirect('/jogador/login');

        $this->assertGuest();
        $this->assertSame($edicao->id, session('inscricao_edicao_id'));
    }

    public function test_jogador_logado_se_inscreve_ao_clicar(): void
    {
        $edicao = $this->edicaoAberta();
        [$usuario, $atleta] = $this->jogador('Lia Prado', 'lia@lifepongbh.test');

        $this->actingAs($usuario)
            ->post('/edicoes/'.$edicao->id.'/inscricao')
            ->assertRedirect('/edicoes/'.$edicao->id)
            ->assertSessionHas('sucesso', 'Você está inscrito.');

        $this->assertSame(
            StatusInscricao::Confirmado,
            $edicao->inscricoes()->where('atleta_id', $atleta->id)->firstOrFail()->status,
        );

        $this->actingAs($usuario)
            ->get('/edicoes/'.$edicao->id)
            ->assertOk()
            ->assertSee('Você está inscrito.')
            ->assertSee('Lia Prado')
            ->assertDontSee('Inscrever');
    }

    public function test_jogador_logado_entra_na_espera_quando_nao_ha_vaga(): void
    {
        $ciclo = app(CicloEdicao::class);
        $edicao = $this->edicaoAberta();

        foreach (range(1, 4) as $i) {
            $ciclo->inscreverJogador(
                $edicao->fresh(),
                Atleta::factory()->create(['nome' => "Confirmado {$i}", 'ativo' => true]),
            );
        }

        [$usuario, $atleta] = $this->jogador('Caio Dias', 'caio@lifepongbh.test');

        $this->actingAs($usuario)
            ->post('/edicoes/'.$edicao->id.'/inscricao')
            ->assertRedirect('/edicoes/'.$edicao->id)
            ->assertSessionHas('sucesso', 'A lista está cheia. Você entrou na lista de espera.');

        $this->assertSame(
            StatusInscricao::Espera,
            $edicao->inscricoes()->where('atleta_id', $atleta->id)->firstOrFail()->status,
        );
    }

    public function test_inscricao_fecha_quando_a_edicao_nao_esta_aberta(): void
    {
        $ciclo = app(CicloEdicao::class);
        $edicao = $ciclo->criar([
            'data' => '2026-12-25',
            'max_jogadores' => 4,
        ]);
        [$usuario] = $this->jogador('Lia Prado', 'lia@lifepongbh.test');

        $this->actingAs($usuario)
            ->from('/edicoes/'.$edicao->id)
            ->post('/edicoes/'.$edicao->id.'/inscricao')
            ->assertRedirect('/edicoes/'.$edicao->id)
            ->assertSessionHas('erro', 'As inscrições desta edição não estão abertas.');

        $this->assertSame(0, $edicao->inscricoes()->count());
    }

    public function test_pagina_publica_escapa_nome_na_lista_de_espera(): void
    {
        $ciclo = app(CicloEdicao::class);
        $edicao = $this->edicaoAberta();

        foreach (range(1, 4) as $i) {
            $ciclo->inscreverJogador(
                $edicao->fresh(),
                Atleta::factory()->create(['nome' => "Confirmado {$i}", 'ativo' => true]),
            );
        }

        $ciclo->inscreverJogador(
            $edicao->fresh(),
            Atleta::factory()->create([
                'nome' => "O'Reilly <script>alert('xss')</script>",
                'ativo' => true,
            ]),
        );

        $this->get('/edicoes/'.$edicao->id)
            ->assertOk()
            ->assertSee('Lista de espera')
            ->assertSee('O&#039;Reilly &lt;script&gt;alert(&#039;xss&#039;)&lt;/script&gt;', false)
            ->assertDontSee("<script>alert('xss')</script>", false);
    }

    private function edicaoAberta(): Edicao
    {
        $ciclo = app(CicloEdicao::class);

        return $ciclo->abrirInscricoes($ciclo->criar([
            'data' => '2026-12-25',
            'max_jogadores' => 4,
            'local' => 'Life Pong',
        ]));
    }

    /**
     * @return array{0: Usuario, 1: Atleta}
     */
    private function jogador(string $nome, string $email): array
    {
        $usuario = Usuario::factory()->create([
            'name' => $nome,
            'email' => $email,
        ]);
        $atleta = Atleta::factory()->create([
            'usuario_id' => $usuario->id,
            'nome' => $nome,
            'ativo' => true,
        ]);

        return [$usuario, $atleta];
    }
}
