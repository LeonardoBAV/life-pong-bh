<?php

namespace Database\Seeders;

use App\Dominio\Ranking\TabelasPadrao;
use App\Models\Rachao;
use App\Models\TabelaPontos;
use App\Models\Usuario;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        Usuario::query()->updateOrCreate(
            ['email' => 'leobav1988@gmail.com'],
            [
                'name' => 'Admin Life Pong',
                'password' => '12345678',
                'admin' => true,
            ],
        );

        $rachao = Rachao::query()->updateOrCreate(
            ['nome' => 'Rachão da Life Pong BH'],
            [
                'dia_semana' => 'sexta',
                'ranking_validade_meses' => 4,
                'ranking_melhores' => 8,
            ],
        );

        foreach (TabelasPadrao::todas() as $categoria => $pontos) {
            TabelaPontos::query()->updateOrCreate(
                ['rachao_id' => $rachao->id, 'categoria' => $categoria],
                $pontos,
            );
        }
    }
}
