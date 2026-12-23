<?php

namespace Tests\Feature;

use App\Enums\StatusInscricao;
use App\Models\Atleta;
use App\Services\CicloEdicao;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ListaEsperaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_jogador_entra_na_espera_quando_a_lista_esta_cheia(): void
    {
        $ciclo = app(CicloEdicao::class);
        $edicao = $ciclo->abrirInscricoes($ciclo->criar([
            'data' => '2026-12-25',
            'max_jogadores' => 4,
        ]));

        foreach (range(1, 4) as $i) {
            $ciclo->inscreverJogador(
                $edicao->fresh(),
                Atleta::factory()->create(['nome' => "Confirmado {$i}", 'ativo' => true]),
            );
        }

        $espera = Atleta::factory()->create(['nome' => 'Na Espera', 'ativo' => true]);
        $inscricao = $ciclo->inscreverJogador($edicao->fresh(), $espera);

        $this->assertSame(StatusInscricao::Espera, $inscricao->status);
        $this->assertSame(4, $edicao->inscricoes()->where('status', StatusInscricao::Confirmado)->count());
        $this->assertSame(1, $edicao->inscricoes()->where('status', StatusInscricao::Espera)->count());
    }

    public function test_cancelar_confirmado_promove_o_primeiro_da_espera(): void
    {
        $ciclo = app(CicloEdicao::class);
        $edicao = $ciclo->abrirInscricoes($ciclo->criar([
            'data' => '2026-12-25',
            'max_jogadores' => 4,
        ]));

        $confirmados = [];

        foreach (range(1, 4) as $i) {
            $confirmados[] = Atleta::factory()->create(['nome' => "Confirmado {$i}", 'ativo' => true]);
            $ciclo->inscreverJogador($edicao->fresh(), $confirmados[$i - 1]);
        }

        $primeiroEspera = Atleta::factory()->create(['nome' => 'Primeiro Espera', 'ativo' => true]);
        $segundoEspera = Atleta::factory()->create(['nome' => 'Segundo Espera', 'ativo' => true]);
        $ciclo->inscreverJogador($edicao->fresh(), $primeiroEspera);
        $ciclo->inscreverJogador($edicao->fresh(), $segundoEspera);

        $ciclo->cancelarInscricaoDoJogador($edicao->fresh(), $confirmados[0]);

        $this->assertFalse($edicao->inscricoes()->where('atleta_id', $confirmados[0]->id)->exists());
        $this->assertSame(
            StatusInscricao::Confirmado,
            $edicao->inscricoes()->where('atleta_id', $primeiroEspera->id)->firstOrFail()->status,
        );
        $this->assertSame(
            StatusInscricao::Espera,
            $edicao->inscricoes()->where('atleta_id', $segundoEspera->id)->firstOrFail()->status,
        );
    }

    public function test_aumentar_teto_promove_quem_estava_na_espera(): void
    {
        $ciclo = app(CicloEdicao::class);
        $edicao = $ciclo->abrirInscricoes($ciclo->criar([
            'data' => '2026-12-25',
            'max_jogadores' => 4,
        ]));

        foreach (range(1, 4) as $i) {
            $ciclo->inscreverJogador(
                $edicao->fresh(),
                Atleta::factory()->create(['nome' => "Confirmado {$i}", 'ativo' => true]),
            );
        }

        $espera = Atleta::factory()->create(['nome' => 'Na Espera', 'ativo' => true]);
        $ciclo->inscreverJogador($edicao->fresh(), $espera);

        $ciclo->atualizarTeto($edicao->fresh(), 5);

        $this->assertSame(
            StatusInscricao::Confirmado,
            $edicao->inscricoes()->where('atleta_id', $espera->id)->firstOrFail()->status,
        );
    }
}
