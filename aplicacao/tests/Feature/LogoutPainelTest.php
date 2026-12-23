<?php

namespace Tests\Feature;

use App\Models\Atleta;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LogoutPainelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_logout_do_jogador_volta_para_a_home(): void
    {
        $jogador = Usuario::factory()->create();
        Atleta::factory()->create([
            'usuario_id' => $jogador->id,
            'nome' => $jogador->name,
            'ativo' => true,
        ]);

        $this->actingAs($jogador)
            ->post('/jogador/logout')
            ->assertRedirect('/');

        $this->assertGuest();
    }

    public function test_logout_do_admin_volta_para_a_home(): void
    {
        $admin = Usuario::query()->where('email', 'admin@lifepongbh.com')->firstOrFail();

        $this->actingAs($admin)
            ->post('/admin/logout')
            ->assertRedirect('/');

        $this->assertGuest();
    }
}
