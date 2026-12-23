<?php

namespace Tests\Feature;

use App\Enums\StatusInscricao;
use App\Filament\Auth\Login;
use App\Models\Atleta;
use App\Models\Edicao;
use App\Models\Usuario;
use App\Services\CadastroAtleta;
use App\Services\CicloEdicao;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AcessoPublicoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_login_depois_do_clique_inscreve_e_volta_para_a_edicao(): void
    {
        $edicao = $this->edicaoAberta();
        $atleta = app(CadastroAtleta::class)->criar([
            'nome' => 'Ana Lima',
            'email' => 'ana@lifepongbh.test',
            'password' => 'senha-ana1',
        ]);

        $this->post('/edicoes/'.$edicao->id.'/inscricao')->assertRedirect('/jogador/login');

        Filament::setCurrentPanel('jogador');

        Livewire::test(Login::class)
            ->fillForm([
                'email' => 'ana@lifepongbh.test',
                'password' => 'senha-ana1',
            ])
            ->call('authenticate')
            ->assertHasNoFormErrors()
            ->assertRedirect('/edicoes/'.$edicao->id);

        $this->assertAuthenticatedAs($atleta->usuario);
        $this->assertSame(
            StatusInscricao::Confirmado,
            $edicao->inscricoes()->where('atleta_id', $atleta->id)->firstOrFail()->status,
        );
    }

    public function test_login_aceita_telefone(): void
    {
        $edicao = $this->edicaoAberta();
        $atleta = app(CadastroAtleta::class)->criar([
            'nome' => 'Pedro Henrique',
            'email' => 'pedro@lifepongbh.test',
            'telefone' => '(31) 95555-4444',
            'password' => 'senha-pedro',
        ]);

        $this->post('/edicoes/'.$edicao->id.'/inscricao')->assertRedirect('/jogador/login');

        Filament::setCurrentPanel('jogador');

        Livewire::test(Login::class)
            ->fillForm([
                'email' => '31 95555-4444',
                'password' => 'senha-pedro',
            ])
            ->call('authenticate')
            ->assertHasNoFormErrors()
            ->assertRedirect('/edicoes/'.$edicao->id);

        $this->assertAuthenticatedAs($atleta->usuario);
    }

    public function test_login_sem_evento_pendente_abre_o_painel_do_jogador(): void
    {
        app(CadastroAtleta::class)->criar([
            'nome' => 'Lia Prado',
            'email' => 'lia@lifepongbh.test',
            'password' => 'senha-lia',
        ]);

        Filament::setCurrentPanel('jogador');

        Livewire::test(Login::class)
            ->fillForm([
                'email' => 'lia@lifepongbh.test',
                'password' => 'senha-lia',
            ])
            ->call('authenticate')
            ->assertHasNoFormErrors()
            ->assertRedirect('/jogador');

        $this->get('/jogador')
            ->assertOk()
            ->assertSee('Súmulas de hoje');
    }

    public function test_entrar_abre_o_login_do_painel_do_atleta(): void
    {
        $this->get('/entrar')
            ->assertRedirect('/jogador/login');

        $this->get('/jogador/login')
            ->assertOk()
            ->assertSee('Login do atleta')
            ->assertSee('Cadastre-se');
    }

    public function test_login_recusa_senha_errada(): void
    {
        app(CadastroAtleta::class)->criar([
            'nome' => 'Marina Alves',
            'email' => 'marina@lifepongbh.test',
            'password' => 'senha-certa',
        ]);

        Filament::setCurrentPanel('jogador');

        Livewire::test(Login::class)
            ->fillForm([
                'email' => 'marina@lifepongbh.test',
                'password' => 'senha-errada',
            ])
            ->call('authenticate')
            ->assertHasFormErrors(['email']);

        $this->assertGuest();
    }

    public function test_cadastro_exige_email(): void
    {
        $this->from('/cadastrar')
            ->post('/cadastrar', [
                'nome' => 'Sem Email',
                'password' => 'senha-nova',
                'password_confirmation' => 'senha-nova',
            ])
            ->assertRedirect('/cadastrar')
            ->assertSessionHasErrors(['email' => 'Informe o e-mail.']);

        $this->assertSame(0, Atleta::query()->where('nome', 'Sem Email')->count());
    }

    public function test_cadastro_depois_do_clique_cria_conta_e_inscreve(): void
    {
        $edicao = $this->edicaoAberta();

        $this->post('/edicoes/'.$edicao->id.'/inscricao')->assertRedirect('/jogador/login');

        $this->get('/cadastrar')
            ->assertOk()
            ->assertSee('Cadastre-se para se inscrever')
            ->assertSee($edicao->titulo());

        $this->post('/cadastrar', [
            'nome' => 'Bruno Costa',
            'email' => 'Bruno@LifePongBH.test',
            'apelido' => 'Bruno',
            'telefone' => '31988887777',
            'password' => 'senha-bruno',
            'password_confirmation' => 'senha-bruno',
        ])->assertRedirect('/edicoes/'.$edicao->id);

        $usuario = Usuario::query()->where('email', 'bruno@lifepongbh.test')->firstOrFail();
        $this->assertAuthenticatedAs($usuario);
        $this->assertSame('31988887777', $usuario->telefone);
        $this->assertSame(
            StatusInscricao::Confirmado,
            $edicao->inscricoes()->where('atleta_id', $usuario->atleta->id)->firstOrFail()->status,
        );
    }

    public function test_cadastro_recusa_email_repetido(): void
    {
        app(CadastroAtleta::class)->criar([
            'nome' => 'Ana Lima',
            'email' => 'ana@lifepongbh.test',
            'password' => 'senha-ana1',
        ]);

        $this->from('/cadastrar')
            ->post('/cadastrar', [
                'nome' => 'Outra Ana',
                'email' => 'ana@lifepongbh.test',
                'password' => 'senha-nova',
                'password_confirmation' => 'senha-nova',
            ])
            ->assertRedirect('/cadastrar')
            ->assertSessionHasErrors(['email' => 'Este e-mail já está em uso. Entre com a sua conta.']);
    }

    private function edicaoAberta(): Edicao
    {
        $ciclo = app(CicloEdicao::class);

        return $ciclo->abrirInscricoes($ciclo->criar([
            'data' => '2026-12-25',
            'max_jogadores' => 4,
        ]));
    }
}
