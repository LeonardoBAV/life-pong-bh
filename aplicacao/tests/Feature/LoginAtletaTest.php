<?php

namespace Tests\Feature;

use App\Filament\Auth\Login;
use App\Models\Usuario;
use App\Services\CadastroAtleta;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class LoginAtletaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_tela_de_login_pede_email_ou_telefone(): void
    {
        $this->get('/jogador/login')
            ->assertOk()
            ->assertSee('E-mail ou telefone')
            ->assertSee('Login do atleta')
            ->assertSee('Conta do atleta. Use o e-mail ou o telefone cadastrado.')
            ->assertSee('Cadastre-se aqui')
            ->assertSee('lp-login-cadastro-link', false)
            ->assertSee('Life Pong BH — Atleta')
            ->assertDontSee('Login do administrador');

        $this->get('/admin/login')
            ->assertOk()
            ->assertSee('E-mail ou telefone')
            ->assertSee('Login do administrador')
            ->assertSee('Conta de quem organiza o rachão.')
            ->assertSee('Life Pong BH — Admin')
            ->assertDontSee('Login do atleta')
            ->assertDontSee('Cadastre-se');
    }

    public function test_atleta_entra_com_email(): void
    {
        app(CadastroAtleta::class)->criar([
            'nome' => 'Ana Lima',
            'email' => 'ana@lifepongbh.test',
            'password' => 'senha-ana',
        ]);
        Filament::setCurrentPanel('jogador');

        Livewire::test(Login::class)
            ->fillForm([
                'email' => 'ana@lifepongbh.test',
                'password' => 'senha-ana',
            ])
            ->call('authenticate')
            ->assertHasNoFormErrors();

        $this->assertAuthenticated();
        $this->assertSame('ana@lifepongbh.test', Usuario::query()->where('email', 'ana@lifepongbh.test')->firstOrFail()->email);
    }

    public function test_atleta_entra_com_telefone(): void
    {
        $atleta = app(CadastroAtleta::class)->criar([
            'nome' => 'Pedro Henrique',
            'email' => 'pedro@lifepongbh.test',
            'telefone' => '(31) 95555-4444',
            'password' => 'senha-pedro',
        ]);
        Filament::setCurrentPanel('jogador');

        Livewire::test(Login::class)
            ->fillForm([
                'email' => '31 95555-4444',
                'password' => 'senha-pedro',
            ])
            ->call('authenticate')
            ->assertHasNoFormErrors();

        $this->assertAuthenticatedAs($atleta->usuario);
    }

    public function test_admin_padrao_entra_com_email_e_senha_do_seeder(): void
    {
        $this->assertSame(1, Usuario::query()->count());

        $admin = Usuario::query()->where('email', 'admin@lifepongbh.com')->firstOrFail();
        $this->assertTrue($admin->admin);

        Filament::setCurrentPanel('admin');

        Livewire::test(Login::class)
            ->fillForm([
                'email' => 'admin@lifepongbh.com',
                'password' => 'lifepongbh',
            ])
            ->call('authenticate')
            ->assertHasNoFormErrors();

        $this->assertAuthenticatedAs($admin);
    }

    public function test_login_recusa_apelido_como_identificador(): void
    {
        app(CadastroAtleta::class)->criar([
            'nome' => 'Marilia Silva',
            'email' => 'marilia@lifepongbh.test',
            'apelido' => 'Marilia',
            'password' => 'senha-marilia',
        ]);
        Filament::setCurrentPanel('jogador');

        Livewire::test(Login::class)
            ->fillForm([
                'email' => 'Marilia',
                'password' => 'senha-marilia',
            ])
            ->call('authenticate')
            ->assertHasFormErrors(['email']);

        $this->assertGuest();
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
}
