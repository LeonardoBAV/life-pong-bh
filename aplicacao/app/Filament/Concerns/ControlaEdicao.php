<?php

namespace App\Filament\Concerns;

use App\Dominio\RegraDeJogo;
use App\Dominio\Sumula\AutorizacaoSumula;
use App\Enums\FasePartida;
use App\Enums\ModeloGrupos;
use App\Enums\StatusEdicao;
use App\Enums\StatusInscricao;
use App\Enums\StatusPartida;
use App\Filament\Jogador\Pages\PerfilAtleta;
use App\Filament\Resources\AtletaResource;
use App\Filament\Resources\EdicaoResource;
use App\Models\Atleta;
use App\Models\Edicao;
use App\Models\Inscricao;
use App\Models\Partida;
use App\Models\Usuario;
use App\Services\CicloEdicao;
use App\Services\MontadorPainel;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Enums\Width;
use Illuminate\Support\Facades\Auth;

trait ControlaEdicao
{
    public string $aba = 'inscricoes';

    /** @var list<int|string> */
    public array $inscricoesSelecionadas = [];

    public function selecionarAba(string $aba): void
    {
        $this->aba = $aba;
    }

    public function perfilDoAtleta(int $atletaId): string
    {
        if ($this->eAdmin()) {
            return AtletaResource::getUrl('view', ['record' => $atletaId]);
        }

        return PerfilAtleta::getUrl(['atleta' => $atletaId], panel: 'jogador');
    }

    public function alternarTodasInscricoes(): void
    {
        $ids = collect($this->painel()['inscricoes'])->pluck('id')->map(fn ($id): int => (int) $id)->all();
        $marcadas = array_map('intval', $this->inscricoesSelecionadas);

        $this->inscricoesSelecionadas = count($marcadas) === count($ids) ? [] : $ids;
    }

    /**
     * @return array<string, mixed>
     */
    public function painel(): array
    {
        /** @var Edicao $edicao */
        $edicao = $this->getRecord();

        return app(MontadorPainel::class)->montar($edicao, $this->eAdmin());
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $painel = $this->painel();

        return [
            'painel' => $painel,
            'draw' => $painel['draw'],
            'lancaSumula' => in_array($painel['statusValor'], ['fase_grupos', 'mata_mata', 'encerrada'], true),
        ];
    }

    protected function acoesVisiveis(string ...$nomes): string
    {
        $html = '';

        foreach ($nomes as $nome) {
            $acao = $this->{$nome.'Action'}();

            if (! $acao->isHidden()) {
                $html .= $acao->toHtml();
            }
        }

        return $html;
    }

    public function eAdmin(): bool
    {
        if (! method_exists(static::class, 'getResource')) {
            return false;
        }

        return static::getResource() === EdicaoResource::class;
    }

    public function destacaBotaoSumula(?int $atletaAId, ?int $atletaBId): bool
    {
        if ($this->eAdmin()) {
            return false;
        }

        $usuario = Auth::user();

        if (! $usuario instanceof Usuario) {
            return false;
        }

        $usuario->loadMissing('atleta');

        return app(AutorizacaoSumula::class)->podeLancar(
            logado: true,
            admin: false,
            atletaDoUsuario: $usuario->atleta?->id,
            atletaA: $atletaAId,
            atletaB: $atletaBId,
            edicaoEncerrada: $this->getRecord()->status === StatusEdicao::Encerrada,
        );
    }

    public function inscreverAction(): Action
    {
        return Action::make('inscrever')
            ->label('Inscrever')
            ->visible(fn (): bool => $this->eAdmin() && in_array($this->getRecord()->status, [
                StatusEdicao::Rascunho,
                StatusEdicao::InscricoesAbertas,
                StatusEdicao::InscricoesFechadas,
                StatusEdicao::GruposDefinidos,
                StatusEdicao::FaseGrupos,
            ], true))
            ->schema([
                Select::make('atleta_id')
                    ->label('Atleta')
                    ->searchable()
                    ->options(fn (): array => Atleta::query()->where('ativo', true)->orderBy('nome')->pluck('nome', 'id')->all())
                    ->required(),
                Select::make('status')
                    ->label('Presença')
                    ->options([
                        StatusInscricao::Confirmado->value => 'Confirmado',
                        StatusInscricao::Espera->value => 'Lista de espera',
                        StatusInscricao::Ausente->value => 'Ausente',
                    ])
                    ->default(StatusInscricao::Confirmado->value)
                    ->required(),
            ])
            ->modalDescription(fn (): ?string => $this->avisoDoSorteio())
            ->action(function (array $data): void {
                $this->executar(function () use ($data): void {
                    $atleta = Atleta::query()->findOrFail($data['atleta_id']);
                    $desfaz = $this->inscricaoDesfazSorteio(StatusInscricao::from($data['status']));
                    app(CicloEdicao::class)->inscrever(
                        $this->getRecord(),
                        $atleta,
                        StatusInscricao::from($data['status']),
                    );
                    Notification::make()
                        ->title($desfaz ? 'Inscrição feita e sorteio desfeito' : 'Inscrição atualizada')
                        ->success()
                        ->send();
                });
            });
    }

    public function cadastrarAtletaAction(): Action
    {
        return Action::make('cadastrarAtleta')
            ->label('Cadastrar atleta')
            ->visible(fn (): bool => $this->podeAlterarInscricoes())
            ->schema([
                TextInput::make('nome')->label('Nome')->required()->maxLength(120),
                TextInput::make('email')
                    ->label('E-mail')
                    ->email()
                    ->required()
                    ->maxLength(160)
                    ->helperText('Obrigatório. O atleta entra com o e-mail ou o telefone cadastrado.'),
                TextInput::make('apelido')->label('Apelido')->maxLength(60),
                TextInput::make('telefone')
                    ->label('Telefone')
                    ->tel()
                    ->maxLength(30),
                TextInput::make('password')
                    ->label('Senha')
                    ->password()
                    ->revealable()
                    ->required(),
                Select::make('status')
                    ->label('Presença')
                    ->options([
                        StatusInscricao::Confirmado->value => 'Confirmado',
                        StatusInscricao::Espera->value => 'Lista de espera',
                        StatusInscricao::Ausente->value => 'Ausente',
                    ])
                    ->default(StatusInscricao::Confirmado->value)
                    ->required(),
            ])
            ->modalDescription(fn (): ?string => $this->avisoDoSorteio())
            ->action(function (array $data): void {
                $this->executar(function () use ($data): void {
                    $desfaz = $this->inscricaoDesfazSorteio(StatusInscricao::from($data['status']));
                    app(CicloEdicao::class)->cadastrarEInscrever(
                        $this->getRecord(),
                        $data,
                        StatusInscricao::from($data['status']),
                    );
                    Notification::make()
                        ->title($desfaz ? 'Atleta inscrito e sorteio desfeito' : 'Atleta cadastrado e inscrito')
                        ->success()
                        ->send();
                });
            });
    }

    public function presencaAction(): Action
    {
        return Action::make('presenca')
            ->label('Presença')
            ->visible(fn (): bool => $this->podeAlterarInscricoes())
            ->fillForm(function (array $arguments): array {
                $inscricao = $this->inscricaoDaAcao($arguments);

                return [
                    'status' => $inscricao?->status->value ?? StatusInscricao::Confirmado->value,
                ];
            })
            ->schema([
                Select::make('status')
                    ->label('Presença')
                    ->options([
                        StatusInscricao::Confirmado->value => 'Confirmado',
                        StatusInscricao::Espera->value => 'Lista de espera',
                        StatusInscricao::Ausente->value => 'Ausente',
                    ])
                    ->required(),
            ])
            ->action(function (array $data, array $arguments): void {
                $this->executar(function () use ($data, $arguments): void {
                    $inscricao = $this->inscricaoDaAcao($arguments);

                    if ($inscricao === null) {
                        throw new RegraDeJogo('Inscrição não encontrada nesta edição.');
                    }

                    app(CicloEdicao::class)->inscrever(
                        $this->getRecord(),
                        $inscricao->atleta,
                        StatusInscricao::from($data['status']),
                    );
                    Notification::make()->title('Presença atualizada')->success()->send();
                });
            });
    }

    public function removerInscricaoAction(): Action
    {
        return Action::make('removerInscricao')
            ->label('Remover')
            ->color('danger')
            ->visible(fn (): bool => $this->podeAlterarInscricoes())
            ->requiresConfirmation()
            ->modalHeading('Remover inscrição')
            ->modalDescription('O atleta sai desta edição. O cadastro dele continua no sistema.')
            ->action(function (array $arguments): void {
                $this->executar(function () use ($arguments): void {
                    $inscricao = $this->inscricaoDaAcao($arguments);

                    if ($inscricao === null) {
                        throw new RegraDeJogo('Inscrição não encontrada nesta edição.');
                    }

                    app(CicloEdicao::class)->removerInscricao($this->getRecord(), $inscricao);
                    $this->inscricoesSelecionadas = array_values(array_filter(
                        $this->inscricoesSelecionadas,
                        fn ($id): bool => (int) $id !== $inscricao->id,
                    ));
                    Notification::make()->title('Inscrição removida')->success()->send();
                });
            });
    }

    public function removerSelecionadasAction(): Action
    {
        return Action::make('removerSelecionadas')
            ->label('Remover selecionados')
            ->color('danger')
            ->visible(fn (): bool => $this->podeAlterarInscricoes())
            ->requiresConfirmation()
            ->modalHeading('Remover inscrições')
            ->modalDescription('Os atletas selecionados saem desta edição. O cadastro deles continua no sistema.')
            ->action(function (): void {
                $this->executar(function (): void {
                    app(CicloEdicao::class)->removerInscricoes(
                        $this->getRecord(),
                        array_map('intval', $this->inscricoesSelecionadas),
                    );
                    $this->inscricoesSelecionadas = [];
                    Notification::make()->title('Inscrições removidas')->success()->send();
                });
            });
    }

    public function sortearAction(): Action
    {
        return Action::make('sortear')
            ->label('Gerar sorteio')
            ->visible(fn (): bool => $this->eAdmin() && in_array($this->getRecord()->status, [
                StatusEdicao::Rascunho,
                StatusEdicao::InscricoesAbertas,
                StatusEdicao::InscricoesFechadas,
                StatusEdicao::GruposDefinidos,
                StatusEdicao::FaseGrupos,
            ], true))
            ->requiresConfirmation()
            ->modalDescription(function (): string {
                if (in_array($this->getRecord()->status, [StatusEdicao::Rascunho, StatusEdicao::InscricoesAbertas], true)) {
                    return 'As inscrições fecham e o sorteio usa os potes do ranking.';
                }

                return 'O sorteio usa os potes do ranking. Se já houver grupos sem placar, eles são refeitos.';
            })
            ->action(function (): void {
                $this->executar(function (): void {
                    app(CicloEdicao::class)->sortear($this->getRecord());
                    Notification::make()->title('Grupos sorteados')->success()->send();
                    $this->aba = 'grupos';
                });
            });
    }

    public function desfazerSorteioAction(): Action
    {
        return Action::make('desfazerSorteio')
            ->label('Desfazer sorteio')
            ->color('danger')
            ->visible(fn (): bool => $this->eAdmin() && app(CicloEdicao::class)->podeDesfazerSorteio($this->getRecord()))
            ->requiresConfirmation()
            ->modalHeading('Desfazer sorteio')
            ->modalDescription('Os grupos somem. As inscrições ficam. Depois é preciso gerar o sorteio de novo.')
            ->action(function (): void {
                $this->executar(function (): void {
                    app(CicloEdicao::class)->desfazerSorteio($this->getRecord());
                    Notification::make()->title('Sorteio desfeito')->success()->send();
                    $this->aba = 'inscricoes';
                });
            });
    }

    public function confirmarGruposAction(): Action
    {
        return Action::make('confirmarGrupos')
            ->label('Confirmar grupos')
            ->visible(fn (): bool => $this->eAdmin() && $this->getRecord()->status === StatusEdicao::InscricoesFechadas && $this->getRecord()->grupos()->exists())
            ->requiresConfirmation()
            ->action(function (): void {
                $this->executar(function (): void {
                    app(CicloEdicao::class)->confirmarGrupos($this->getRecord());
                    Notification::make()->title('Grupos confirmados')->success()->send();
                });
            });
    }

    public function gerarPdfAction(): Action
    {
        return Action::make('gerarPdf')
            ->label('Gerar PDF')
            ->url(fn (): string => route('filament.admin.edicoes.sumulas', ['edicao' => $this->getRecord()]))
            ->openUrlInNewTab()
            ->visible(fn (): bool => $this->eAdmin()
                && $this->getRecord()->status === StatusEdicao::GruposDefinidos
                && $this->getRecord()->partidas()->where('fase', FasePartida::Grupos)->exists());
    }

    public function iniciarGruposAction(): Action
    {
        return Action::make('iniciarGrupos')
            ->label('Iniciar fase de grupos')
            ->visible(fn (): bool => $this->eAdmin() && $this->getRecord()->status === StatusEdicao::GruposDefinidos)
            ->action(function (): void {
                $this->executar(function (): void {
                    app(CicloEdicao::class)->iniciarFaseGrupos($this->getRecord());
                    Notification::make()->title('Fase de grupos iniciada')->success()->send();
                });
            });
    }

    public function trocarAction(): Action
    {
        return Action::make('trocar')
            ->label('Trocar atletas')
            ->visible(fn (): bool => $this->eAdmin() && $this->getRecord()->grupos()->exists() && in_array($this->getRecord()->status, [
                StatusEdicao::InscricoesFechadas,
                StatusEdicao::GruposDefinidos,
                StatusEdicao::FaseGrupos,
            ], true))
            ->schema([
                Select::make('atleta_a')->label('Atleta')->options(fn (): array => $this->opcoesDeGrupo())->required(),
                Select::make('atleta_b')->label('Troca com')->options(fn (): array => $this->opcoesDeGrupo())->required(),
            ])
            ->action(function (array $data): void {
                $this->executar(function () use ($data): void {
                    app(CicloEdicao::class)->trocar($this->getRecord(), (int) $data['atleta_a'], (int) $data['atleta_b']);
                    Notification::make()->title('Atletas trocados')->success()->send();
                });
            });
    }

    public function confirmarChaveAction(): Action
    {
        return Action::make('confirmarChave')
            ->label('Confirmar chave')
            ->visible(fn (): bool => $this->eAdmin() && $this->getRecord()->status === StatusEdicao::FaseGrupos)
            ->requiresConfirmation()
            ->modalDescription('A prévia vira a chave do mata-mata. Confira as folgas e se algum jogo da abertura é 2º contra 2º.')
            ->action(function (): void {
                $this->executar(function (): void {
                    app(CicloEdicao::class)->confirmarChave($this->getRecord());
                    Notification::make()->title('Chave confirmada')->success()->send();
                    $this->aba = 'draw';
                });
            });
    }

    public function sumulaAction(): Action
    {
        return Action::make('sumula')
            ->label('Súmula')
            ->modalHeading('Súmula')
            ->modalWidth(Width::FiveExtraLarge)
            ->modalSubmitActionLabel('Gravar')
            ->fillForm(function (array $arguments): array {
                $partida = $this->partidaDaSumula($arguments);

                if ($partida === null) {
                    return [];
                }
                $dados = [
                    'wo' => $partida->status->value === 'wo',
                    'vencedor_id' => $partida->vencedor_id,
                ];

                foreach ($partida->sets as $set) {
                    $dados['s'.$set->numero.'a'] = $set->pontos_a;
                    $dados['s'.$set->numero.'b'] = $set->pontos_b;
                }

                return $dados;
            })
            ->schema(function (array $arguments): array {
                $partida = $this->partidaDaSumula($arguments);

                if ($partida === null) {
                    return [];
                }
                $nomeA = $partida->atletaA?->nomeNaSumula() ?? 'Atleta A';
                $nomeB = $partida->atletaB?->nomeNaSumula() ?? 'Atleta B';
                $apagaChave = $partida->fase === FasePartida::Grupos
                    && Partida::query()
                        ->where('edicao_id', $partida->edicao_id)
                        ->where('fase', '!=', FasePartida::Grupos)
                        ->whereIn('status', [StatusPartida::Encerrada, StatusPartida::Wo])
                        ->exists();

                $campos = [
                    Toggle::make('wo')->label('WO')->live(),
                    Select::make('vencedor_id')
                        ->label('Vencedor do WO')
                        ->options(array_filter([
                            $partida->atleta_a_id => $nomeA,
                            $partida->atleta_b_id => $nomeB,
                        ]))
                        ->visible(fn (Get $get): bool => (bool) $get('wo'))
                        ->required(fn (Get $get): bool => (bool) $get('wo')),
                ];

                if ($apagaChave) {
                    $campos[] = Toggle::make('apagar_chave')
                        ->label('Apagar o mata-mata já lançado')
                        ->helperText('Reeditar um jogo de grupo apaga a chave.');
                }

                $sets = [];

                for ($numero = 1; $numero <= 5; $numero++) {
                    $sets[] = Section::make("Set {$numero}")
                        ->compact()
                        ->columns(2)
                        ->schema([
                            TextInput::make('s'.$numero.'a')->label($nomeA)->numeric()->minValue(0),
                            TextInput::make('s'.$numero.'b')->label($nomeB)->numeric()->minValue(0),
                        ]);
                }

                $campos[] = Grid::make(['default' => 1, 'lg' => 2])
                    ->schema($sets)
                    ->visible(fn (Get $get): bool => ! $get('wo'));

                return $campos;
            })
            ->disabledSchema(function (array $arguments): bool {
                $partida = $this->partidaDaSumula($arguments);

                return $partida === null || ! $this->podeEditar($partida);
            })
            ->modalSubmitAction(function (array $arguments) {
                $partida = $this->partidaDaSumula($arguments);

                return $partida !== null && $this->podeEditar($partida) ? null : false;
            })
            ->action(function (array $data, array $arguments): void {
                $this->executar(function () use ($data, $arguments): void {
                    $partida = $this->partidaDaSumula($arguments);

                    if ($partida === null) {
                        throw new RegraDeJogo('Jogo não encontrado.');
                    }

                    $sets = [];
                    $wo = (bool) ($data['wo'] ?? false);

                    if (! $wo) {
                        for ($numero = 1; $numero <= 5; $numero++) {
                            $pontosA = $data['s'.$numero.'a'] ?? null;
                            $pontosB = $data['s'.$numero.'b'] ?? null;
                            $vazioA = $pontosA === null || $pontosA === '';
                            $vazioB = $pontosB === null || $pontosB === '';

                            if ($vazioA && $vazioB) {
                                continue;
                            }

                            if ($vazioA || $vazioB) {
                                throw new RegraDeJogo('Preencha os dois lados do set.');
                            }

                            $sets[] = ['pontos_a' => (int) $pontosA, 'pontos_b' => (int) $pontosB];
                        }
                    }

                    app(CicloEdicao::class)->lancarSumula(Auth::user(), $partida, [
                        'wo' => $wo,
                        'vencedor_id' => $data['vencedor_id'] ?? null,
                        'sets' => $sets,
                    ], (bool) ($data['apagar_chave'] ?? false));
                    Notification::make()->title('Súmula gravada')->success()->send();
                });
            });
    }

    public function abrirInscricoesAction(): Action
    {
        return Action::make('abrirInscricoes')
            ->label('Abrir inscrições')
            ->visible(fn (): bool => $this->eAdmin() && $this->getRecord()->status === StatusEdicao::Rascunho)
            ->action(fn () => $this->executar(function (): void {
                app(CicloEdicao::class)->abrirInscricoes($this->getRecord());
                Notification::make()->title('Inscrições abertas')->success()->send();
            }));
    }

    public function fecharInscricoesAction(): Action
    {
        return Action::make('fecharInscricoes')
            ->label('Fechar inscrições')
            ->visible(fn (): bool => $this->eAdmin() && $this->getRecord()->status === StatusEdicao::InscricoesAbertas)
            ->requiresConfirmation()
            ->modalDescription('A categoria da edição fica gravada pelo número de confirmados.')
            ->action(fn () => $this->executar(function (): void {
                app(CicloEdicao::class)->fecharInscricoes($this->getRecord());
                Notification::make()->title('Inscrições fechadas')->success()->send();
            }));
    }

    public function reabrirInscricoesAction(): Action
    {
        return Action::make('reabrirInscricoes')
            ->label('Reabrir inscrições')
            ->visible(fn (): bool => $this->eAdmin()
                && $this->getRecord()->status === StatusEdicao::InscricoesFechadas
                && ! $this->getRecord()->grupos()->exists())
            ->requiresConfirmation()
            ->modalDescription('A categoria sai e as inscrições voltam a ficar abertas.')
            ->action(fn () => $this->executar(function (): void {
                app(CicloEdicao::class)->reabrirInscricoes($this->getRecord());
                Notification::make()->title('Inscrições reabertas')->success()->send();
            }));
    }

    public function encerrarAction(): Action
    {
        return Action::make('encerrar')
            ->label('Encerrar edição')
            ->visible(fn (): bool => $this->eAdmin() && $this->getRecord()->status === StatusEdicao::MataMata)
            ->requiresConfirmation()
            ->action(fn () => $this->executar(function (): void {
                app(CicloEdicao::class)->encerrar($this->getRecord());
                Notification::make()->title('Edição encerrada e ranking atualizado')->success()->send();
            }));
    }

    public function reabrirAction(): Action
    {
        return Action::make('reabrir')
            ->label('Reabrir')
            ->visible(fn (): bool => $this->eAdmin() && $this->getRecord()->status === StatusEdicao::Encerrada)
            ->requiresConfirmation()
            ->modalDescription('As pontuações desta edição são recalculadas quando ela for encerrada de novo.')
            ->action(fn () => $this->executar(function (): void {
                app(CicloEdicao::class)->reabrir($this->getRecord());
                Notification::make()->title('Edição reaberta')->success()->send();
            }));
    }

    public function cancelarAction(): Action
    {
        return Action::make('cancelar')
            ->label('Cancelar edição')
            ->color('danger')
            ->visible(fn (): bool => $this->eAdmin() && $this->getRecord()->status !== StatusEdicao::Encerrada && $this->getRecord()->status !== StatusEdicao::Cancelada)
            ->requiresConfirmation()
            ->action(fn () => $this->executar(function (): void {
                app(CicloEdicao::class)->cancelar($this->getRecord());
                Notification::make()->title('Edição cancelada')->success()->send();
            }));
    }

    public function tetoAction(): Action
    {
        return Action::make('teto')
            ->label('Mudar teto')
            ->visible(fn (): bool => $this->eAdmin())
            ->schema([
                TextInput::make('max_jogadores')->label('Teto de confirmados')->numeric()->minValue(4)->required()
                    ->default(fn (): int => $this->getRecord()->max_jogadores),
            ])
            ->action(function (array $data): void {
                $this->executar(function () use ($data): void {
                    app(CicloEdicao::class)->atualizarTeto($this->getRecord(), (int) $data['max_jogadores']);
                    Notification::make()->title('Teto atualizado')->success()->send();
                });
            });
    }

    public function modeloAction(): Action
    {
        return Action::make('modelo')
            ->label('Mudar modelo')
            ->visible(fn (): bool => $this->eAdmin() && ! in_array($this->getRecord()->status, [StatusEdicao::MataMata, StatusEdicao::Encerrada, StatusEdicao::Cancelada], true))
            ->schema([
                Select::make('modelo_grupos')
                    ->label('Modelo de grupos')
                    ->options(collect(ModeloGrupos::cases())->mapWithKeys(fn (ModeloGrupos $modelo): array => [$modelo->value => $modelo->label()])->all())
                    ->required(),
            ])
            ->action(function (array $data): void {
                $this->executar(function () use ($data): void {
                    app(CicloEdicao::class)->atualizarModelo(
                        $this->getRecord(),
                        ModeloGrupos::from($data['modelo_grupos']),
                        $this->getRecord()->grupos()->exists(),
                    );
                    Notification::make()->title('Modelo atualizado')->success()->send();
                });
            });
    }

    protected function getHeaderActions(): array
    {
        if (! $this->eAdmin()) {
            return [];
        }

        return [
            $this->abrirInscricoesAction(),
            $this->fecharInscricoesAction(),
            $this->reabrirInscricoesAction(),
            $this->encerrarAction(),
            $this->reabrirAction(),
            $this->cancelarAction(),
        ];
    }

    /**
     * @return array<int, string>
     */
    private function opcoesDeGrupo(): array
    {
        /** @var Edicao $edicao */
        $edicao = $this->getRecord();
        $opcoes = [];

        foreach ($edicao->grupos()->with('atletas.atleta')->orderBy('letra')->get() as $grupo) {
            foreach ($grupo->atletas as $vinculo) {
                $pote = $vinculo->pote ? ' · pote '.$vinculo->pote : '';
                $opcoes[$vinculo->atleta_id] = $grupo->letra.' — '.$vinculo->atleta->nomeExibicao().$pote;
            }
        }

        return $opcoes;
    }

    private function avisoDoSorteio(): ?string
    {
        if (! app(CicloEdicao::class)->podeDesfazerSorteio($this->getRecord())) {
            return null;
        }

        return 'Inscrever um confirmado desfaz o sorteio atual. Depois gere os grupos de novo.';
    }

    private function inscricaoDesfazSorteio(StatusInscricao $status): bool
    {
        return $status === StatusInscricao::Confirmado
            && app(CicloEdicao::class)->podeDesfazerSorteio($this->getRecord());
    }

    private function podeAlterarInscricoes(): bool
    {
        return $this->eAdmin() && ! in_array($this->getRecord()->status, [
            StatusEdicao::MataMata,
            StatusEdicao::Encerrada,
            StatusEdicao::Cancelada,
        ], true);
    }

    private function inscricaoDaAcao(array $arguments): ?Inscricao
    {
        $id = $arguments['inscricao'] ?? null;

        if (! $id) {
            return null;
        }

        return Inscricao::query()
            ->with('atleta')
            ->where('edicao_id', $this->getRecord()->id)
            ->whereKey($id)
            ->first();
    }

    private function partidaDaSumula(array $arguments): ?Partida
    {
        $id = $arguments['partida'] ?? null;

        if (! $id) {
            return null;
        }

        return Partida::query()
            ->with(['sets', 'atletaA', 'atletaB'])
            ->where('edicao_id', $this->getRecord()->id)
            ->find($id);
    }

    private function podeEditar(Partida $partida): bool
    {
        $usuario = Auth::user();

        if (! $usuario instanceof Usuario) {
            return false;
        }

        $usuario->loadMissing('atleta');

        return app(AutorizacaoSumula::class)->podeLancar(
            logado: true,
            admin: (bool) $usuario->admin,
            atletaDoUsuario: $usuario->atleta?->id,
            atletaA: $partida->atleta_a_id,
            atletaB: $partida->atleta_b_id,
            edicaoEncerrada: $this->getRecord()->status === StatusEdicao::Encerrada,
        );
    }

    private function executar(callable $callback): void
    {
        try {
            $callback();
            $this->getRecord()->refresh();
        } catch (RegraDeJogo $excecao) {
            Notification::make()->title($excecao->getMessage())->danger()->send();
            $this->halt();
        }
    }
}
