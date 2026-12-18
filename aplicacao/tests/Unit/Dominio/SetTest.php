<?php

declare(strict_types=1);

namespace Tests\Unit\Dominio;

use App\Dominio\RegraDeJogo;
use App\Dominio\Sets\ValidadorPartida;
use App\Dominio\Sets\ValidadorSet;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class SetTest extends TestCase
{
    #[DataProvider('placaresInvalidos')]
    public function test_recusa_set_invalido(int $pontosA, int $pontosB): void
    {
        $validador = new ValidadorSet;

        $this->assertFalse($validador->valido($pontosA, $pontosB));
        $this->expectException(RegraDeJogo::class);
        $validador->validar($pontosA, $pontosB);
    }

    public static function placaresInvalidos(): array
    {
        return [
            '11–10' => [11, 10],
            '12–11' => [12, 11],
            '10–8' => [10, 8],
            '15–12' => [15, 12],
            'ambos abaixo de 11' => [9, 7],
            'empate' => [11, 11],
            '13–10' => [13, 10],
        ];
    }

    #[DataProvider('placaresValidos')]
    public function test_aceita_set_valido(int $pontosA, int $pontosB): void
    {
        $this->assertTrue((new ValidadorSet)->valido($pontosA, $pontosB));
    }

    public static function placaresValidos(): array
    {
        return [
            '11–0' => [11, 0],
            '11–9' => [11, 9],
            '12–10' => [12, 10],
            '13–11' => [13, 11],
            '14–12' => [14, 12],
            '15–13' => [15, 13],
        ];
    }

    public function test_nao_grava_quarto_set_depois_de_tres_a_zero(): void
    {
        $this->expectException(RegraDeJogo::class);

        (new ValidadorPartida)->validar([
            ['pontos_a' => 11, 'pontos_b' => 0],
            ['pontos_a' => 11, 'pontos_b' => 0],
            ['pontos_a' => 11, 'pontos_b' => 0],
            ['pontos_a' => 11, 'pontos_b' => 0],
        ]);
    }

    public function test_nao_grava_quinto_set_depois_de_tres_a_um(): void
    {
        $this->expectException(RegraDeJogo::class);

        (new ValidadorPartida)->validar([
            ['pontos_a' => 11, 'pontos_b' => 5],
            ['pontos_a' => 11, 'pontos_b' => 7],
            ['pontos_a' => 3, 'pontos_b' => 11],
            ['pontos_a' => 11, 'pontos_b' => 9],
            ['pontos_a' => 11, 'pontos_b' => 4],
        ]);
    }

    public function test_melhor_de_cinco_encerra_em_tres_sets(): void
    {
        $resultado = (new ValidadorPartida)->validar([
            ['pontos_a' => 11, 'pontos_b' => 9],
            ['pontos_a' => 8, 'pontos_b' => 11],
            ['pontos_a' => 11, 'pontos_b' => 7],
            ['pontos_a' => 10, 'pontos_b' => 12],
            ['pontos_a' => 11, 'pontos_b' => 6],
        ]);

        $this->assertSame('a', $resultado->vencedor);
        $this->assertSame(3, $resultado->setsA);
        $this->assertSame(2, $resultado->setsB);
    }
}
