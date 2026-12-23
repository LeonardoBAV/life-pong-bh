<?php

namespace Tests\Feature;

use App\Dominio\RegraDeJogo;
use App\Enums\StatusInscricao;
use App\Filament\Resources\AtletaResource\Pages\CreateAtleta;
use App\Filament\Resources\EdicaoResource\Pages\ViewEdicao;
use App\Models\Atleta;
use App\Models\Usuario;
use App\Services\CadastroAtleta;
use App\Services\CicloEdicao;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class CadastroAtletaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_cadastro_com_email_cria_usuario_ligado(): void
    {
        $atleta = app(CadastroAtleta::class)->criar([
            'nome' => 'Nina Costa',
            'email' => 'Nina@LifePongBH.test',
            'password' => 'senha-nina',
        ]);

        $this->assertNotNull($atleta->usuario_id);
        $this->assertSame('nina@lifepongbh.test', $atleta->usuario->email);
        $this->assertNull($atleta->usuario->telefone);
        $this->assertTrue(Hash::check('senha-nina', $atleta->usuario->password));
        $this->assertDatabaseHas('users', [
            'id' => $atleta->usuario_id,
            'email' => 'nina@lifepongbh.test',
        ]);
    }

    public function test_cadastro_exige_email(): void
    {
        $this->expectException(RegraDeJogo::class);
        $this->expectExceptionMessage('Informe o e-mail do atleta.');

        app(CadastroAtleta::class)->criar([
            'nome' => 'Caio Dias',
            'telefone' => '(31) 98888-7777',
            'password' => 'senha-caio',
        ]);
    }

    public function test_cadastro_com_email_e_telefone_cria_usuario_ligado(): void
    {
        $atleta = app(CadastroAtleta::class)->criar([
            'nome' => 'Caio Dias',
            'email' => 'caio@lifepongbh.test',
            'telefone' => '(31) 98888-7777',
            'password' => 'senha-caio',
        ]);

        $this->assertSame('31988887777', $atleta->telefone);
        $this->assertSame('31988887777', $atleta->usuario->telefone);
        $this->assertSame('caio@lifepongbh.test', $atleta->usuario->email);
        $this->assertNotNull($atleta->usuario_id);
    }

    public function test_atleta_nao_grava_sem_usuario(): void
    {
        $this->expectException(RegraDeJogo::class);
        $this->expectExceptionMessage('Todo atleta precisa de um usuário.');

        Atleta::query()->create([
            'nome' => 'Solto',
            'ativo' => true,
        ]);
    }

    public function test_cadastrar_e_inscrever_cria_usuario_do_atleta(): void
    {
        $ciclo = app(CicloEdicao::class);
        $edicao = $ciclo->abrirInscricoes($ciclo->criar([
            'data' => '2027-01-08',
            'max_jogadores' => 8,
        ]));

        $inscricao = $ciclo->cadastrarEInscrever($edicao, [
            'nome' => 'Lia Prado',
            'email' => 'lia@lifepongbh.test',
            'telefone' => '31977776666',
            'password' => 'senha-lia',
        ], StatusInscricao::Confirmado);

        $this->assertSame('Lia Prado', $inscricao->atleta->nome);
        $this->assertNotNull($inscricao->atleta->usuario_id);
        $this->assertSame('31977776666', $inscricao->atleta->usuario->telefone);
        $this->assertSame('lia@lifepongbh.test', $inscricao->atleta->usuario->email);
    }

    public function test_formulario_de_cadastro_mostra_apelido_entre_email_e_telefone(): void
    {
        $admin = Usuario::query()->where('email', 'admin@lifepongbh.com')->firstOrFail();

        $this->actingAs($admin)
            ->get('/admin/atletas/criar')
            ->assertOk()
            ->assertSeeInOrder(['Nome', 'E-mail', 'Apelido', 'Telefone', 'Senha']);
    }

    public function test_admin_cadastra_atleta_pelo_painel_com_telefone(): void
    {
        $admin = Usuario::query()->where('email', 'admin@lifepongbh.com')->firstOrFail();
        Filament::setCurrentPanel('admin');

        Livewire::actingAs($admin)
            ->test(CreateAtleta::class)
            ->fillForm([
                'nome' => 'Bruno Costa',
                'email' => 'bruno@lifepongbh.test',
                'telefone' => '31 96666-5555',
                'password' => 'senha-bruno',
                'ativo' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $atleta = Atleta::query()->where('nome', 'Bruno Costa')->firstOrFail();
        $this->assertNotNull($atleta->usuario_id);
        $this->assertSame('31966665555', $atleta->usuario->telefone);
        $this->assertSame('bruno@lifepongbh.test', $atleta->usuario->email);
    }

    public function test_admin_nao_cadastra_atleta_pelo_painel_sem_email(): void
    {
        $admin = Usuario::query()->where('email', 'admin@lifepongbh.com')->firstOrFail();
        Filament::setCurrentPanel('admin');

        Livewire::actingAs($admin)
            ->test(CreateAtleta::class)
            ->fillForm([
                'nome' => 'Bruno Costa',
                'apelido' => 'Bruno',
                'password' => 'senha-bruno',
                'ativo' => true,
            ])
            ->call('create')
            ->assertHasFormErrors(['email']);
    }

    public function test_admin_cadastra_atleta_no_evento_com_email(): void
    {
        $admin = Usuario::query()->where('email', 'admin@lifepongbh.com')->firstOrFail();
        $ciclo = app(CicloEdicao::class);
        $edicao = $ciclo->abrirInscricoes($ciclo->criar([
            'data' => '2027-01-15',
            'max_jogadores' => 8,
        ]));
        Filament::setCurrentPanel('admin');

        Livewire::actingAs($admin)
            ->test(ViewEdicao::class, ['record' => $edicao->id])
            ->callAction('cadastrarAtleta', [
                'nome' => 'Lia Prado',
                'email' => 'lia-evento@lifepongbh.test',
                'apelido' => 'Lia',
                'password' => 'senha-lia',
                'status' => StatusInscricao::Confirmado->value,
            ])
            ->assertHasNoActionErrors()
            ->assertNotified();

        $atleta = Atleta::query()->where('nome', 'Lia Prado')->firstOrFail();
        $this->assertSame('Lia', $atleta->apelido);
        $this->assertSame('lia-evento@lifepongbh.test', $atleta->usuario->email);
        $this->assertSame(1, $edicao->inscricoes()->where('atleta_id', $atleta->id)->count());
    }
}