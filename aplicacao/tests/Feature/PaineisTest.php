<?php

namespace Tests\Feature;

use App\Models\Usuario;
use App\Services\CicloEdicao;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaineisTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_a_home_aponta_os_dois_paineis(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Painel do admin')
            ->assertSee('Painel do jogador');
    }

    public function test_admin_entra_e_jogador_nao_entra_no_painel_admin(): void
    {
        $admin = Usuario::query()->where('email', 'admin@lifepongbh.test')->firstOrFail();
        $jogador = Usuario::factory()->create();

        $this->actingAs($admin)->get('/admin')->assertOk();

        auth()->logout();
        $this->flushSession();

        $this->actingAs($jogador)->get('/admin')->assertForbidden();
        $this->actingAs($jogador)->get('/jogador')->assertOk();
    }

    public function test_as_telas_do_rachao_abrem(): void
    {
        $admin = Usuario::query()->where('email', 'admin@lifepongbh.test')->firstOrFail();
        $edicao = app(CicloEdicao::class)->criar([
            'data' => '2026-12-18',
            'max_jogadores' => 16,
            'local' => 'Life Pong',
        ]);

        $this->actingAs($admin)
            ->get('/admin/edicoes/'.$edicao->id)
            ->assertOk()
            ->assertSee('Inscrições')
            ->assertSee('Grupos')
            ->assertSee('Draw');

        $this->actingAs($admin)->get('/admin/ranking')->assertOk();
        $this->actingAs($admin)->get('/admin/configuracao')->assertOk();
        $this->actingAs($admin)->get('/admin/atletas')->assertOk();
        $this->actingAs($admin)->get('/admin/usuarios')->assertOk();

        $jogador = Usuario::factory()->create();
        auth()->logout();
        $this->flushSession();

        $this->actingAs($jogador)
            ->get('/jogador/edicoes/'.$edicao->id)
            ->assertOk()
            ->assertSee('Draw')
            ->assertDontSee('Gerar sorteio');

        $this->actingAs($jogador)->get('/jogador/ranking')->assertOk();
        $this->actingAs($jogador)->get('/jogador/historico')->assertOk()->assertSee('ligado a um atleta');
    }

    public function test_visitante_vai_para_o_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/jogador')->assertRedirect('/jogador/login');
    }
}
