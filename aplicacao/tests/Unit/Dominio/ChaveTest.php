<?php

declare(strict_types=1);

namespace Tests\Unit\Dominio;

use App\Dominio\Chave\Classificado;
use App\Dominio\Chave\GeradorChave;
use App\Dominio\Chave\JogoChave;
use App\Dominio\Chave\PreviaChave;
use PHPUnit\Framework\TestCase;

class ChaveTest extends TestCase
{
    public function test_quatro_grupos_cruzam_a_com_c_e_b_com_d(): void
    {
        $previa = (new GeradorChave)->gerar($this->classificados(['A', 'B', 'C', 'D']));

        $this->assertSame(8, $previa->tamanho);
        $this->assertSame(0, $previa->folgas);
        $this->assertFalse($previa->temSegundoContraSegundo);

        $this->assertNotNull($this->jogo($previa, 'A1', 'C2'));
        $this->assertNotNull($this->jogo($previa, 'C1', 'A2'));
        $this->assertNotNull($this->jogo($previa, 'B1', 'D2'));
        $this->assertNotNull($this->jogo($previa, 'D1', 'B2'));

        $semiAc = $this->semiDos($previa, ['A1', 'C2'], ['C1', 'A2']);
        $semiBd = $this->semiDos($previa, ['B1', 'D2'], ['D1', 'B2']);

        $this->assertNotNull($semiAc);
        $this->assertNotNull($semiBd);
        $this->assertNotSame($semiAc->slot, $semiBd->slot);

        $finais = array_values(array_filter($previa->jogos, fn (JogoChave $jogo): bool => $jogo->fase === 'final'));
        $this->assertCount(1, $finais);
        $this->assertSame([$semiAc->slot, $semiBd->slot], [$finais[0]->slotOrigemA, $finais[0]->slotOrigemB]);
    }

    public function test_tres_grupos_tem_duas_folgas(): void
    {
        $previa = (new GeradorChave)->gerar([
            $this->seed('A', 1, 1, 9, 2),
            $this->seed('A', 2, 2, 2, 3),
            $this->seed('B', 1, 3, 6, 4),
            $this->seed('B', 2, 4, 1, 3),
            $this->seed('C', 1, 5, 3, 5),
            $this->seed('C', 2, 6, 1, 4),
        ]);

        $this->assertSame(8, $previa->tamanho);
        $this->assertSame(2, $previa->folgas);
        $this->assertSame(['A1', 'B1'], $previa->quemFolga);
        $this->assertTrue($previa->temSegundoContraSegundo);
        $this->assertNotNull($this->jogo($previa, 'C1', 'A2'));
        $this->assertNotNull($this->jogo($previa, 'B2', 'C2'));
        $this->assertNotSame($this->metade($previa, 1), $this->metade($previa, 2));
        $this->assertNotSame($this->metade($previa, 3), $this->metade($previa, 4));
        $this->assertSame(1, $this->byesNaMetade($previa, 0));
        $this->assertSame(1, $this->byesNaMetade($previa, 1));

        foreach ($previa->primeiraRodada() as $jogo) {
            if ($jogo->bye || $jogo->rotuloA === null || $jogo->rotuloB === null) {
                continue;
            }

            $this->assertNotSame($jogo->rotuloA[0], $jogo->rotuloB[0]);
        }
    }

    public function test_folga_do_segundo_segue_a_campanha(): void
    {
        $classificados = [];
        $id = 1;

        foreach (['A', 'B', 'C', 'D', 'E'] as $letra) {
            $classificados[] = $this->seed($letra, 1, $id++, 6, 3);
        }

        $classificados[] = $this->seed('A', 2, $id++, 4, 3);
        $classificados[] = $this->seed('B', 2, $id++, 2, 3);
        $classificados[] = $this->seed('C', 2, $id++, 1, 9);
        $classificados[] = $this->seed('D', 2, $id++, 0, 3);
        $classificados[] = $this->seed('E', 2, $id++, 0, 0);

        $previa = (new GeradorChave)->gerar($classificados);

        $this->assertSame(16, $previa->tamanho);
        $this->assertSame(6, $previa->folgas);
        $this->assertContains('A2', $previa->quemFolga);
        $this->assertNotContains('B2', $previa->quemFolga);
        $this->assertNotContains('C2', $previa->quemFolga);
        $this->assertNotContains('E2', $previa->quemFolga);
        $this->assertTrue($previa->temSegundoContraSegundo);
        $this->assertCount(2, array_filter(
            $previa->primeiraRodada(),
            fn (JogoChave $jogo): bool => ! $jogo->bye,
        ));
    }

    public function test_dois_grupos_cruzam_a_com_b(): void
    {
        $previa = (new GeradorChave)->gerar($this->classificados(['A', 'B']));

        $this->assertSame(4, $previa->tamanho);
        $this->assertNotNull($this->jogo($previa, 'A1', 'B2'));
        $this->assertNotNull($this->jogo($previa, 'B1', 'A2'));
        $this->assertCount(1, array_filter($previa->jogos, fn (JogoChave $jogo): bool => $jogo->fase === 'final'));
    }

    public function test_um_grupo_vai_direto_para_a_final(): void
    {
        $previa = (new GeradorChave)->gerar($this->classificados(['A']));

        $this->assertSame(2, $previa->tamanho);
        $this->assertCount(1, $previa->jogos);
        $this->assertSame('final', $previa->jogos[0]->fase);
        $this->assertSame('A1', $previa->jogos[0]->rotuloA);
        $this->assertSame('A2', $previa->jogos[0]->rotuloB);
    }

    /**
     * @param  list<string>  $letras
     * @return list<Classificado>
     */
    private function classificados(array $letras): array
    {
        $lista = [];
        $id = 1;

        foreach ($letras as $letra) {
            $lista[] = $this->seed($letra, 1, $id++, 6, 2);
            $lista[] = $this->seed($letra, 2, $id++, 3, 4);
        }

        return $lista;
    }

    private function seed(string $grupo, int $posicao, int $id, int $setsGanhos, int $setsPerdidos): Classificado
    {
        return new Classificado($grupo, $posicao, $id, $setsGanhos, $setsPerdidos, $setsGanhos * 11, $setsPerdidos * 9, $id);
    }

    private function jogo(PreviaChave $previa, string $a, string $b): ?JogoChave
    {
        foreach ($previa->primeiraRodada() as $jogo) {
            $rotulos = array_values(array_filter([$jogo->rotuloA, $jogo->rotuloB]));
            sort($rotulos);
            $esperado = [$a, $b];
            sort($esperado);

            if ($rotulos === $esperado) {
                return $jogo;
            }
        }

        return null;
    }

    /**
     * @param  list<string>  $um
     * @param  list<string>  $outro
     */
    private function semiDos(PreviaChave $previa, array $um, array $outro): ?JogoChave
    {
        $slotUm = $this->jogo($previa, $um[0], $um[1])?->slot;
        $slotOutro = $this->jogo($previa, $outro[0], $outro[1])?->slot;

        foreach ($previa->jogos as $jogo) {
            if ($jogo->fase !== 'semi') {
                continue;
            }

            $origens = [$jogo->slotOrigemA, $jogo->slotOrigemB];
            sort($origens);
            $esperado = [$slotUm, $slotOutro];
            sort($esperado);

            if ($origens === $esperado) {
                return $jogo;
            }
        }

        return null;
    }

    private function metade(PreviaChave $previa, int $atletaId): int
    {
        $porMetade = intdiv($previa->tamanho, 4);

        foreach ($previa->primeiraRodada() as $jogo) {
            if ($jogo->atletaAId === $atletaId || $jogo->atletaBId === $atletaId) {
                return intdiv($jogo->slot, $porMetade);
            }
        }

        $this->fail("Atleta {$atletaId} não está na abertura.");
    }

    private function byesNaMetade(PreviaChave $previa, int $metade): int
    {
        $porMetade = intdiv($previa->tamanho, 4);
        $total = 0;

        foreach ($previa->primeiraRodada() as $jogo) {
            if ($jogo->bye && intdiv($jogo->slot, $porMetade) === $metade) {
                $total++;
            }
        }

        return $total;
    }
}
