<?php

namespace Tests\Feature;

use App\Enums\StatusInscricao;
use App\Filament\Resources\UsuarioResource\Pages\ListUsuarios;
use App\Models\Atleta;
use App\Models\Usuario;
use App\Services\CicloEdicao;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class RemocaoUsuarioTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_admin_ve_acao_remover_na_tabela_de_usuarios(): void
    {
        $admin = Usuario::query()->where('email', 'admin@lifepongbh.com')->firstOrFail();

        $this->actingAs($admin)
            ->get('/admin/usuarios')
            ->assertOk()
            ->assertSee('Remover');
    }

    public function test_admin_remove_usuario_sem_atleta(): void
    {
        $admin = Usuario::query()->where('email', 'admin@lifepongbh.com')->firstOrFail();
        $usuario = Usuario::factory()->create([
            'name' => 'Conta Avulsa',
            'email' => 'avulsa@lifepongbh.test',
        ]);
        Filament::setCurrentPanel('admin');

        Livewire::actingAs($admin)
            ->test(ListUsuarios::class)
            ->callAction(TestAction::make('delete')->table($usuario))
            ->assertNotified();

        $this->assertModelMissing($usuario);
    }

    public function test_admin_remove_usuario_e_atleta_sem_participacao(): void
    {
        $admin = Usuario::query()->where('email', 'admin@lifepongbh.com')->firstOrFail();
        $usuario = Usuario::factory()->create([
            'name' => 'Lia Prado',
            'email' => 'lia@lifepongbh.test',
        ]);
        $atleta = Atleta::factory()->create([
            'usuario_id' => $usuario->id,
            'nome' => 'Lia Prado',
            'ativo' => true,
        ]);
        Filament::setCurrentPanel('admin');

        Livewire::actingAs($admin)
            ->test(ListUsuarios::class)
            ->callAction(TestAction::make('delete')->table($usuario))
            ->assertNotified();

        $this->assertModelMissing($usuario);
        $this->assertModelMissing($atleta);
        $this->assertSame(0, Atleta::query()->whereNull('usuario_id')->count());
    }

    public function test_admin_nao_remove_atleta_que_ja_participou_de_evento(): void
    {
        $admin = Usuario::query()->where('email', 'admin@lifepongbh.com')->firstOrFail();
        $usuario = Usuario::factory()->create([
            'name' => 'Caio Dias',
            'email' => 'caio@lifepongbh.test',
        ]);
        $atleta = Atleta::factory()->create([
            'usuario_id' => $usuario->id,
            'nome' => 'Caio Dias',
            'ativo' => true,
        ]);
        $ciclo = app(CicloEdicao::class);
        $edicao = $ciclo->abrirInscricoes($ciclo->criar([
            'data' => '2026-12-25',
            'max_jogadores' => 8,
        ]));
        $ciclo->inscrever($edicao->fresh(), $atleta, StatusInscricao::Confirmado);
        Filament::setCurrentPanel('admin');

        Livewire::actingAs($admin)
            ->test(ListUsuarios::class)
            ->callAction(TestAction::make('delete')->table($usuario))
            ->assertNotified();

        $this->assertModelExists($usuario);
        $this->assertModelExists($atleta);
        $this->assertSame(1, $edicao->inscricoes()->where('atleta_id', $atleta->id)->count());
    }

    public function test_admin_nao_remove_a_propria_conta(): void
    {
        $admin = Usuario::query()->where('email', 'admin@lifepongbh.com')->firstOrFail();
        Filament::setCurrentPanel('admin');

        Livewire::actingAs($admin)
            ->test(ListUsuarios::class)
            ->callAction(TestAction::make('delete')->table($admin))
            ->assertNotified();

        $this->assertModelExists($admin);
    }

    public function test_jogador_nao_abre_a_tabela_de_usuarios(): void
    {
        $jogador = Usuario::factory()->create();
        Atleta::factory()->create([
            'usuario_id' => $jogador->id,
            'nome' => $jogador->name,
            'ativo' => true,
        ]);

        $this->actingAs($jogador)
            ->get('/admin/usuarios')
            ->assertForbidden();
    }
}
