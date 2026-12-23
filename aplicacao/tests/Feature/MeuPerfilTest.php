<?php

namespace Tests\Feature;

use App\Filament\Jogador\Pages\MeuPerfil;
use App\Models\Usuario;
use App\Services\CadastroAtleta;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class MeuPerfilTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Filament::setCurrentPanel('jogador');
    }

    public function test_atleta_abre_a_tela_de_perfil(): void
    {
        $atleta = app(CadastroAtleta::class)->criar([
            'nome' => 'Ana Lima',
            'email' => 'ana@lifepongbh.test',
            'apelido' => 'Aninha',
            'telefone' => '31988887777',
            'password' => 'senha-ana',
        ]);

        $this->actingAs($atleta->usuario)
            ->get('/jogador/meu-perfil')
            ->assertOk()
            ->assertSee('Meu perfil');

        Livewire::test(MeuPerfil::class)
            ->assertFormSet([
                'nome' => 'Ana Lima',
                'email' => 'ana@lifepongbh.test',
                'apelido' => 'Aninha',
                'telefone' => '31988887777',
            ]);
    }

    public function test_atleta_atualiza_dados_sem_trocar_senha(): void
    {
        $atleta = app(CadastroAtleta::class)->criar([
            'nome' => 'Pedro Silva',
            'email' => 'pedro@lifepongbh.test',
            'password' => 'senha-pedro',
        ]);

        Livewire::actingAs($atleta->usuario)
            ->test(MeuPerfil::class)
            ->fillForm([
                'nome' => 'Pedro S.',
                'email' => 'pedro.novo@lifepongbh.test',
                'apelido' => 'Pedrão',
                'telefone' => '31977776666',
            ])
            ->call('salvar')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $atleta->refresh();
        $usuario = $atleta->usuario()->firstOrFail();

        $this->assertSame('Pedro S.', $atleta->nome);
        $this->assertSame('Pedrão', $atleta->apelido);
        $this->assertSame('pedro.novo@lifepongbh.test', $usuario->email);
        $this->assertSame('31977776666', $usuario->telefone);
        $this->assertTrue(Hash::check('senha-pedro', $usuario->password));
    }

    public function test_atleta_troca_a_senha_com_a_atual_correta(): void
    {
        $atleta = app(CadastroAtleta::class)->criar([
            'nome' => 'Lia Prado',
            'email' => 'lia@lifepongbh.test',
            'password' => 'senha-lia',
        ]);

        Livewire::actingAs($atleta->usuario)
            ->test(MeuPerfil::class)
            ->fillForm([
                'senha_atual' => 'senha-lia',
                'password' => 'senha-nova-lia',
                'password_confirmation' => 'senha-nova-lia',
            ])
            ->call('salvar')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $usuario = $atleta->usuario()->firstOrFail()->fresh();
        $this->assertTrue(Hash::check('senha-nova-lia', $usuario->password));
    }

    public function test_troca_de_senha_exige_a_senha_atual(): void
    {
        $atleta = app(CadastroAtleta::class)->criar([
            'nome' => 'Caio Dias',
            'email' => 'caio@lifepongbh.test',
            'password' => 'senha-caio',
        ]);

        Livewire::actingAs($atleta->usuario)
            ->test(MeuPerfil::class)
            ->fillForm([
                'senha_atual' => 'senha-errada',
                'password' => 'senha-nova-caio',
                'password_confirmation' => 'senha-nova-caio',
            ])
            ->call('salvar')
            ->assertHasFormErrors(['senha_atual']);

        $this->assertTrue(Hash::check('senha-caio', $atleta->usuario()->firstOrFail()->password));
    }

    public function test_usuario_sem_atleta_nao_abre_o_perfil(): void
    {
        $usuario = Usuario::factory()->create();

        $this->actingAs($usuario)
            ->get('/jogador/meu-perfil')
            ->assertForbidden();
    }
}
