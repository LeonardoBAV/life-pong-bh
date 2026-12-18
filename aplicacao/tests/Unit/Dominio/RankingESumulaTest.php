<?php

declare(strict_types=1);

namespace Tests\Unit\Dominio;

use App\Dominio\Ranking\CalculadoraCategoria;
use App\Dominio\Ranking\CalculadoraRanking;
use App\Dominio\Ranking\PontuacaoRanking;
use App\Dominio\Sumula\AutorizacaoSumula;
use PHPUnit\Framework\TestCase;

class RankingESumulaTest extends TestCase
{
    public function test_categoria_smash_a_partir_de_dezesseis(): void
    {
        $calculadora = new CalculadoraCategoria;

        $this->assertSame('contender', $calculadora->peloNumero(4));
        $this->assertSame('contender', $calculadora->peloNumero(7));
        $this->assertSame('star_contender', $calculadora->peloNumero(8));
        $this->assertSame('star_contender', $calculadora->peloNumero(11));
        $this->assertSame('champions', $calculadora->peloNumero(12));
        $this->assertSame('champions', $calculadora->peloNumero(15));
        $this->assertSame('smash', $calculadora->peloNumero(16));
        $this->assertSame('smash', $calculadora->peloNumero(24));
    }

    public function test_ranking_usa_so_as_oito_maiores_dentro_de_quatro_meses(): void
    {
        $pontuacoes = [];

        for ($i = 1; $i <= 16; $i++) {
            $pontuacoes[] = new PontuacaoRanking(1, 'Ana', '2026-12-01', $i, $i);
        }

        $pontuacoes[] = new PontuacaoRanking(1, 'Ana', '2026-01-02', 500, 99);
        $pontuacoes[] = new PontuacaoRanking(1, 'Ana', '2026-08-18', 400, 98);
        $pontuacoes[] = new PontuacaoRanking(1, 'Ana', '2026-08-19', 7, 97);
        $pontuacoes[] = new PontuacaoRanking(2, 'Bruno', '2026-11-01', 10, 50);
        $pontuacoes[] = new PontuacaoRanking(2, 'Bruno', '2026-11-08', 10, 51);
        $pontuacoes[] = new PontuacaoRanking(2, 'Bruno', '2026-11-15', 10, 52);
        $pontuacoes[] = new PontuacaoRanking(2, 'Bruno', '2026-11-22', 10, 53);

        $linhas = (new CalculadoraRanking)->calcular($pontuacoes, 4, 8, '2026-12-18');

        $this->assertSame(1, $linhas[0]->atletaId);
        $this->assertSame(100, $linhas[0]->total);
        $this->assertCount(8, $linhas[0]->entraram);
        $this->assertNotContains(500, array_map(fn (PontuacaoRanking $item): int => $item->pontos, $linhas[0]->entraram));
        $this->assertNotContains(400, array_map(fn (PontuacaoRanking $item): int => $item->pontos, $linhas[0]->entraram));
        $this->assertSame(40, $linhas[1]->total);
    }

    public function test_desempate_do_ranking(): void
    {
        $pontuacoes = [
            new PontuacaoRanking(1, 'Caio', '2026-12-01', 50, 1),
            new PontuacaoRanking(1, 'Caio', '2026-11-01', 50, 2),
            new PontuacaoRanking(2, 'Bia', '2026-12-01', 40, 3),
            new PontuacaoRanking(2, 'Bia', '2026-11-01', 60, 4),
            new PontuacaoRanking(3, 'Duda', '2026-12-10', 70, 5),
            new PontuacaoRanking(3, 'Duda', '2026-11-01', 30, 6),
            new PontuacaoRanking(4, 'Eva', '2026-12-01', 70, 7),
            new PontuacaoRanking(4, 'Eva', '2026-11-01', 30, 8),
        ];

        $linhas = (new CalculadoraRanking)->calcular($pontuacoes, 4, 8, '2026-12-18');
        $ids = array_map(fn ($linha): int => $linha->atletaId, $linhas);

        $this->assertSame([3, 4, 2, 1], $ids);
    }

    public function test_no_dia_do_prazo_a_pontuacao_sai(): void
    {
        $calculadora = new CalculadoraRanking;

        $this->assertFalse($calculadora->vigente('2026-08-18', '2026-12-18', 4));
        $this->assertTrue($calculadora->vigente('2026-08-19', '2026-12-18', 4));
    }

    public function test_sumula_recusada_para_quem_nao_esta_no_jogo(): void
    {
        $autorizacao = new AutorizacaoSumula;

        $this->assertFalse($autorizacao->podeLancar(false, false, 1, 1, 2, false));
        $this->assertFalse($autorizacao->podeLancar(true, false, 9, 1, 2, false));
        $this->assertFalse($autorizacao->podeLancar(true, false, null, 1, 2, false));
        $this->assertTrue($autorizacao->podeLancar(true, false, 1, 1, 2, false));
        $this->assertTrue($autorizacao->podeLancar(true, false, 2, 1, 2, false));
        $this->assertTrue($autorizacao->podeLancar(true, true, 9, 1, 2, false));
        $this->assertFalse($autorizacao->podeLancar(true, false, 1, 1, 2, true));
        $this->assertTrue($autorizacao->podeLancar(true, true, 9, 1, 2, true));
    }
}
