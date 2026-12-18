<?php

namespace Tests\Feature;

use App\Enums\StatusInscricao;
use App\Models\Atleta;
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

        $atleta = Atleta::query()->create(['nome' => 'Lia Prado', 'apelido' => 'Lia', 'ativo' => true]);
        app(CicloEdicao::class)->abrirInscricoes($edicao);
        app(CicloEdicao::class)->inscrever($edicao->fresh(), $atleta, StatusInscricao::Confirmado);

        $this->actingAs($admin)
            ->get('/admin/edicoes/'.$edicao->id)
            ->assertOk()
            ->assertSee('Inscrições')
            ->assertSee('Grupos')
            ->assertSee('Draw')
            ->assertSee('Cadastrar atleta')
            ->assertSee('Lia Prado')
            ->assertSee('/admin/atletas/'.$atleta->id);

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
            ->assertSee('Lia Prado')
            ->assertSee('/jogador/atletas/'.$atleta->id)
            ->assertDontSee('Gerar sorteio')
            ->assertDontSee('Desfazer sorteio')
            ->assertDontSee('Cadastrar atleta')
            ->assertDontSee('Remover selecionados');

        $this->actingAs($jogador)
            ->get('/jogador/atletas/'.$atleta->id)
            ->assertOk()
            ->assertSee('Lia Prado');

        $this->actingAs($jogador)->get('/jogador/ranking')->assertOk();
        $this->actingAs($jogador)->get('/jogador/historico')->assertOk()->assertSee('ligado a um atleta');
    }

    public function test_painel_mostra_horario_da_inscricao(): void
    {
        $this->travelTo('2026-12-18 11:17:00');

        $admin = Usuario::query()->where('email', 'admin@lifepongbh.test')->firstOrFail();
        $edicao = app(CicloEdicao::class)->criar([
            'data' => '2026-12-18',
            'max_jogadores' => 16,
            'local' => 'Life Pong',
        ]);

        $primeiro = Atleta::query()->create(['nome' => 'Lia Prado', 'apelido' => 'Lia', 'ativo' => true]);
        $segundo = Atleta::query()->create(['nome' => 'Ana Lima', 'apelido' => 'Ana', 'ativo' => true]);
        app(CicloEdicao::class)->abrirInscricoes($edicao);
        app(CicloEdicao::class)->inscrever($edicao->fresh(), $primeiro, StatusInscricao::Confirmado);

        $this->travelTo('2026-12-18 11:42:00');
        app(CicloEdicao::class)->inscrever($edicao->fresh(), $segundo, StatusInscricao::Confirmado);

        $this->actingAs($admin)
            ->get('/admin/edicoes/'.$edicao->id)
            ->assertOk()
            ->assertSee('Inscrito às')
            ->assertDontSee('<th>Apelido</th>', false)
            ->assertDontSee('18/12/2026 11:17')
            ->assertDontSee('18/12/2026 11:42')
            ->assertSeeInOrder(['Inscrito às', 'Atleta', '11:17', 'Lia Prado', '11:42', 'Ana Lima']);

        $jogador = Usuario::factory()->create();
        auth()->logout();
        $this->flushSession();

        $this->actingAs($jogador)
            ->get('/jogador/edicoes/'.$edicao->id)
            ->assertOk()
            ->assertSee('Inscrito às')
            ->assertDontSee('<th>Apelido</th>', false)
            ->assertSee('11:17')
            ->assertSee('11:42')
            ->assertDontSee('18/12/2026 11:17')
            ->assertDontSee('18/12/2026 11:42');
    }

    public function test_visitante_vai_para_o_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/jogador')->assertRedirect('/jogador/login');
    }
}
