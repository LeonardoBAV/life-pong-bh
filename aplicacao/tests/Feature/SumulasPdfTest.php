<?php

namespace Tests\Feature;

use App\Enums\ModeloGrupos;
use App\Enums\StatusEdicao;
use App\Enums\StatusInscricao;
use App\Filament\Resources\EdicaoResource\Pages\ViewEdicao as ViewEdicaoAdmin;
use App\Models\Atleta;
use App\Models\Edicao;
use App\Models\Usuario;
use App\Services\CicloEdicao;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SumulasPdfTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_admin_baixa_pdf_com_sumulas_em_branco_dos_grupos_definidos(): void
    {
        $admin = Usuario::query()->where('email', 'leobav1988@gmail.com')->firstOrFail();
        $edicao = $this->edicaoComGruposDefinidos(['Lia Prado', 'Ana Lima', 'Bruno Costa', 'Caio Dias']);

        $resposta = $this->actingAs($admin)
            ->get('/admin/edicoes/'.$edicao->id.'/sumulas.pdf');

        $resposta
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertHeader('content-disposition', 'inline; filename="sumulas-edicao-'.$edicao->numero.'.pdf"');

        $pdf = $resposta->getContent();
        $this->assertNotFalse($pdf);
        $this->assertStringStartsWith('%PDF-1.4', $pdf);
        $this->assertStringContainsString('Grupo', $pdf);
        $this->assertStringContainsString('Lia Prado', $pdf);
        $this->assertStringContainsString('Ana Lima', $pdf);
        $this->assertStringContainsString('Bruno Costa', $pdf);
        $this->assertStringContainsString('Caio Dias', $pdf);
        $this->assertStringContainsString('1'.chr(0xBA).' SET', $pdf);
        $this->assertStringContainsString('5'.chr(0xBA).' SET', $pdf);
    }

    public function test_pdf_das_sumulas_usa_o_apelido_quando_o_atleta_tem_apelido(): void
    {
        $admin = Usuario::query()->where('email', 'leobav1988@gmail.com')->firstOrFail();
        $ciclo = app(CicloEdicao::class);
        $edicao = $ciclo->criar([
            'data' => '2026-12-18',
            'max_jogadores' => 8,
            'modelo_grupos' => ModeloGrupos::TriosEDuplas,
            'local' => 'Life Pong',
        ]);
        $ciclo->abrirInscricoes($edicao);

        foreach ([
            ['nome' => 'Lia Prado', 'apelido' => 'Lili'],
            ['nome' => 'Ana Lima', 'apelido' => 'Anita'],
            ['nome' => 'Bruno Costa', 'apelido' => 'Brunao'],
            ['nome' => 'Caio Dias', 'apelido' => 'Caca'],
        ] as $dados) {
            $ciclo->inscrever(
                $edicao->fresh(),
                Atleta::factory()->create([...$dados, 'ativo' => true]),
                StatusInscricao::Confirmado,
            );
        }

        $edicao = $ciclo->confirmarGrupos($ciclo->sortear($ciclo->fecharInscricoes($edicao->fresh()), 7));

        $pdf = $this->actingAs($admin)
            ->get('/admin/edicoes/'.$edicao->id.'/sumulas.pdf')
            ->assertOk()
            ->getContent();

        $this->assertNotFalse($pdf);
        $this->assertStringContainsString('Lili', $pdf);
        $this->assertStringContainsString('Anita', $pdf);
        $this->assertStringContainsString('Brunao', $pdf);
        $this->assertStringContainsString('Caca', $pdf);
        $this->assertStringNotContainsString('Lia Prado', $pdf);
        $this->assertStringNotContainsString('Ana Lima', $pdf);
    }

    public function test_botao_gerar_pdf_aparece_na_aba_de_grupos_definidos(): void
    {
        $admin = Usuario::query()->where('email', 'leobav1988@gmail.com')->firstOrFail();
        $edicao = $this->edicaoComGruposDefinidos(['Lia Prado', 'Ana Lima', 'Bruno Costa', 'Caio Dias']);

        Livewire::actingAs($admin)
            ->test(ViewEdicaoAdmin::class, ['record' => $edicao->id])
            ->call('selecionarAba', 'grupos')
            ->assertSee('Gerar PDF')
            ->assertSeeHtml('/admin/edicoes/'.$edicao->id.'/sumulas.pdf');
    }

    public function test_botao_gerar_pdf_nao_aparece_antes_de_confirmar_os_grupos(): void
    {
        $admin = Usuario::query()->where('email', 'leobav1988@gmail.com')->firstOrFail();
        $ciclo = app(CicloEdicao::class);
        $edicao = $ciclo->criar([
            'data' => '2026-12-18',
            'max_jogadores' => 8,
            'modelo_grupos' => ModeloGrupos::TriosEDuplas,
        ]);
        $ciclo->abrirInscricoes($edicao);

        foreach (['Lia Prado', 'Ana Lima', 'Bruno Costa', 'Caio Dias'] as $nome) {
            $ciclo->inscrever(
                $edicao->fresh(),
                Atleta::factory()->create(['nome' => $nome, 'ativo' => true]),
                StatusInscricao::Confirmado,
            );
        }

        $edicao = $ciclo->sortear($ciclo->fecharInscricoes($edicao->fresh()), 7);

        Livewire::actingAs($admin)
            ->test(ViewEdicaoAdmin::class, ['record' => $edicao->id])
            ->call('selecionarAba', 'grupos')
            ->assertDontSee('Gerar PDF');
    }

    public function test_visitante_e_jogador_nao_baixam_o_pdf_das_sumulas(): void
    {
        $edicao = $this->edicaoComGruposDefinidos(['Lia Prado', 'Ana Lima', 'Bruno Costa', 'Caio Dias']);
        $jogador = Usuario::factory()->create();

        $this->get('/admin/edicoes/'.$edicao->id.'/sumulas.pdf')
            ->assertRedirect('/admin/login');

        $this->actingAs($jogador)
            ->get('/admin/edicoes/'.$edicao->id.'/sumulas.pdf')
            ->assertForbidden();
    }

    public function test_pdf_das_sumulas_fica_indisponivel_depois_de_iniciar_a_fase_de_grupos(): void
    {
        $admin = Usuario::query()->where('email', 'leobav1988@gmail.com')->firstOrFail();
        $edicao = $this->edicaoComGruposDefinidos(['Lia Prado', 'Ana Lima', 'Bruno Costa', 'Caio Dias']);
        $edicao = app(CicloEdicao::class)->iniciarFaseGrupos($edicao);

        $this->actingAs($admin)
            ->get('/admin/edicoes/'.$edicao->id.'/sumulas.pdf')
            ->assertNotFound();

        $this->assertSame(StatusEdicao::FaseGrupos, $edicao->status);
    }

    /**
     * @param  list<string>  $nomes
     */
    private function edicaoComGruposDefinidos(array $nomes): Edicao
    {
        $ciclo = app(CicloEdicao::class);
        $edicao = $ciclo->criar([
            'data' => '2026-12-18',
            'max_jogadores' => 8,
            'modelo_grupos' => ModeloGrupos::TriosEDuplas,
            'local' => 'Life Pong',
        ]);
        $ciclo->abrirInscricoes($edicao);

        foreach ($nomes as $nome) {
            $ciclo->inscrever(
                $edicao->fresh(),
                Atleta::factory()->create(['nome' => $nome, 'ativo' => true]),
                StatusInscricao::Confirmado,
            );
        }

        return $ciclo->confirmarGrupos($ciclo->sortear($ciclo->fecharInscricoes($edicao->fresh()), 7));
    }
}
