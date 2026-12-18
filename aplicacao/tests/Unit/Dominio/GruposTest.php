<?php

declare(strict_types=1);

namespace Tests\Unit\Dominio;

use App\Dominio\Grupos\AtletaSorteio;
use App\Dominio\Grupos\ClassificadorGrupo;
use App\Dominio\Grupos\FormadorGrupos;
use App\Dominio\Grupos\JogoGrupo;
use App\Dominio\Grupos\SorteioPotes;
use PHPUnit\Framework\TestCase;

class GruposTest extends TestCase
{
    public function test_doze_pessoas_viram_quatro_trios(): void
    {
        $tamanhos = (new FormadorGrupos)->tamanhos('trios_e_duplas', 12);

        $this->assertSame([3, 3, 3, 3], $tamanhos);
    }

    public function test_noite_de_oito_nos_tres_modelos(): void
    {
        $formador = new FormadorGrupos;

        $this->assertSame([3, 3, 2], $formador->tamanhos('trios_e_duplas', 8));
        $this->assertSame([2, 2, 2, 2], $formador->tamanhos('duplas_e_trio', 8));
        $this->assertSame([4, 4], $formador->tamanhos('sobra_em_quarteto', 8));
    }

    public function test_dez_pessoas_tem_um_quarteto(): void
    {
        $tamanhos = (new FormadorGrupos)->tamanhos('sobra_em_quarteto', 10);

        $this->assertSame([3, 3, 4], $tamanhos);
        $this->assertSame(1, count(array_filter($tamanhos, fn (int $tamanho): bool => $tamanho === 4)));
    }

    public function test_tabelas_da_spec(): void
    {
        $formador = new FormadorGrupos;

        $trios = [
            4 => [2, 2],
            5 => [3, 2],
            6 => [3, 3],
            7 => [3, 2, 2],
            9 => [3, 3, 3],
            10 => [3, 3, 2, 2],
            11 => [3, 3, 3, 2],
        ];

        foreach ($trios as $confirmados => $esperado) {
            $this->assertSame($esperado, $formador->tamanhos('trios_e_duplas', $confirmados), "trios {$confirmados}");
        }

        $this->assertSame([3, 2, 2, 2], $formador->tamanhos('duplas_e_trio', 9));
        $this->assertSame([2, 2, 2, 2, 2, 2], $formador->tamanhos('duplas_e_trio', 12));
        $this->assertSame([3, 4, 4], $formador->tamanhos('sobra_em_quarteto', 11));
        $this->assertSame([3, 3, 3, 4], $formador->tamanhos('sobra_em_quarteto', 13));
        $this->assertSame([3, 3, 4, 4], $formador->tamanhos('sobra_em_quarteto', 14));
        $this->assertSame([3, 2], $formador->tamanhos('sobra_em_quarteto', 5));
    }

    public function test_potes_numa_noite_de_oito(): void
    {
        $tamanhos = (new FormadorGrupos)->tamanhos('trios_e_duplas', 8);
        $atletas = [];

        for ($i = 1; $i <= 8; $i++) {
            $atletas[] = new AtletaSorteio($i, "Atleta {$i}", 90 - ($i * 10), 90 - ($i * 10), '2026-12-01');
        }

        $sorteio = new SorteioPotes;

        for ($semente = 1; $semente <= 25; $semente++) {
            $grupos = $sorteio->sortear($tamanhos, $atletas, $semente);
            $potesUm = [];

            foreach ($grupos as $grupo) {
                $potes = array_map(fn ($atleta): ?int => $atleta->pote, $grupo->atletas);
                $this->assertSame($potes, array_values(array_unique($potes)), "grupo {$grupo->letra} semente {$semente}");

                foreach ($grupo->atletas as $atleta) {
                    if ($atleta->pote === 1) {
                        $potesUm[] = $atleta->atletaId;
                    }
                }

                if ($grupo->tamanho === 2) {
                    $this->assertNotContains(3, $potes);
                }

                if ($grupo->tamanho === 3) {
                    $this->assertContains(3, $potes);
                }
            }

            sort($potesUm);
            $this->assertSame([1, 2, 3], $potesUm);
        }
    }

    public function test_potes_de_doze_espalham_o_ranking(): void
    {
        $tamanhos = (new FormadorGrupos)->tamanhos('trios_e_duplas', 12);
        $atletas = [];

        for ($i = 1; $i <= 12; $i++) {
            $atletas[] = new AtletaSorteio($i, "Atleta {$i}", 130 - ($i * 10), 130 - ($i * 10), '2026-12-01');
        }

        $grupos = (new SorteioPotes)->sortear($tamanhos, $atletas, 7);
        $porPote = [];

        foreach ($grupos as $grupo) {
            $this->assertCount(3, $grupo->atletas);
            $potes = [];

            foreach ($grupo->atletas as $atleta) {
                $potes[] = $atleta->pote;
                $porPote[$atleta->pote][] = $atleta->atletaId;
                $this->assertSame($atleta->atletaId, $atleta->posicaoRanking);
            }

            sort($potes);
            $this->assertSame([1, 2, 3], $potes);
        }

        sort($porPote[1]);
        $this->assertSame([1, 2, 3, 4], $porPote[1]);
    }

    public function test_quarteto_recebe_o_pote_quatro(): void
    {
        $tamanhos = (new FormadorGrupos)->tamanhos('sobra_em_quarteto', 10);
        $atletas = [];

        for ($i = 1; $i <= 10; $i++) {
            $atletas[] = new AtletaSorteio($i, "Atleta {$i}", 110 - ($i * 10), 110 - ($i * 10), '2026-12-01');
        }

        $grupos = (new SorteioPotes)->sortear($tamanhos, $atletas, 3);
        $poteQuatro = null;

        foreach ($grupos as $grupo) {
            foreach ($grupo->atletas as $atleta) {
                if ($atleta->pote === 4) {
                    $poteQuatro = $grupo;
                    $this->assertSame(10, $atleta->atletaId);
                }
            }
        }

        $this->assertNotNull($poteQuatro);
        $this->assertSame(4, $poteQuatro->tamanho);
    }

    public function test_um_grupo_so_nao_usa_pote(): void
    {
        $atletas = [];

        for ($i = 1; $i <= 4; $i++) {
            $atletas[] = new AtletaSorteio($i, "Atleta {$i}", $i * 10, $i * 10, '2026-12-01');
        }

        $grupos = (new SorteioPotes)->sortear([4], $atletas, 1);

        $this->assertCount(1, $grupos);

        foreach ($grupos[0]->atletas as $atleta) {
            $this->assertNull($atleta->pote);
            $this->assertNotNull($atleta->posicaoRanking);
        }
    }

    public function test_sem_pontuacao_vai_para_o_fim_do_sorteio(): void
    {
        $atletas = [
            new AtletaSorteio(1, 'Sem', null),
            new AtletaSorteio(2, 'Também', null),
            new AtletaSorteio(3, 'Top', 100, 100, '2026-12-01'),
            new AtletaSorteio(4, 'Meio', 40, 40, '2026-12-01'),
        ];

        for ($semente = 1; $semente <= 15; $semente++) {
            $grupos = (new SorteioPotes)->sortear([2, 2], $atletas, $semente);

            foreach ($grupos as $grupo) {
                foreach ($grupo->atletas as $atleta) {
                    if ($atleta->pote === 1) {
                        $this->assertContains($atleta->atletaId, [3, 4]);
                        $this->assertNotNull($atleta->posicaoRanking);
                    }

                    if (in_array($atleta->atletaId, [1, 2], true)) {
                        $this->assertNull($atleta->posicaoRanking);
                    }
                }
            }
        }
    }

    public function test_classificacao_por_vitorias_e_confronto_direto(): void
    {
        $jogos = [
            $this->jogo(1, 2, 1, 3, 2),
            $this->jogo(1, 3, 3, 0, 3),
            $this->jogo(1, 4, 1, 3, 0),
            $this->jogo(2, 3, 2, 3, 0),
            $this->jogo(2, 4, 2, 3, 0),
            $this->jogo(4, 3, 4, 3, 0),
        ];

        $ordem = (new ClassificadorGrupo)->ordenar([1, 2, 3, 4], $jogos, [1 => 1, 2 => 2, 3 => 3, 4 => 4]);

        $this->assertSame([1, 2, 4, 3], $ordem);
    }

    public function test_tres_empatados_usam_razao_de_sets_e_pontos_entre_eles(): void
    {
        $jogos = [
            $this->jogo(1, 2, 1, 3, 0, 33, 20),
            $this->jogo(2, 3, 2, 3, 0, 33, 15),
            $this->jogo(3, 1, 3, 3, 2, 34, 30),
        ];

        $ordem = (new ClassificadorGrupo)->ordenar([1, 2, 3], $jogos, [1 => 1, 2 => 1, 3 => 1]);

        $this->assertSame([1, 2, 3], $ordem);
    }

    public function test_wo_fica_fora_do_saldo_de_sets(): void
    {
        $jogos = [
            new JogoGrupo(1, 2, 1, true),
            $this->jogo(2, 3, 2, 3, 2, 33, 28),
            $this->jogo(3, 1, 3, 3, 1, 33, 20),
        ];

        $ordem = (new ClassificadorGrupo)->ordenar([1, 2, 3], $jogos, [1 => 1, 2 => 2, 3 => 3]);

        // Contar o WO como 3–0 colocaria o atleta 1 à frente do 3.
        $this->assertSame([2, 3, 1], $ordem);
    }

    public function test_empate_final_usa_o_sorteio_registrado(): void
    {
        $ordem = (new ClassificadorGrupo)->ordenar([1, 2], [], [1 => 4, 2 => 9]);

        $this->assertSame([2, 1], $ordem);
    }

    private function jogo(int $a, int $b, int $vencedor, int $setsA, int $setsB, int $pontosA = 33, int $pontosB = 20): JogoGrupo
    {
        return new JogoGrupo($a, $b, $vencedor, false, $setsA, $setsB, $pontosA, $pontosB);
    }
}
