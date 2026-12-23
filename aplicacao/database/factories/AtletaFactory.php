<?php

namespace Database\Factories;

use App\Models\Atleta;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Atleta>
 */
class AtletaFactory extends Factory
{
    protected $model = Atleta::class;

    public function definition(): array
    {
        $nome = fake()->name();

        return [
            'usuario_id' => Usuario::factory()->state(fn (): array => ['name' => $nome]),
            'nome' => $nome,
            'apelido' => null,
            'telefone' => null,
            'ativo' => true,
        ];
    }
}
