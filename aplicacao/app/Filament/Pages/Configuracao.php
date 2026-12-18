<?php

namespace App\Filament\Pages;

use App\Enums\Categoria;
use App\Models\Rachao;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class Configuracao extends Page
{
    protected static ?string $slug = 'configuracao';

    protected static ?string $title = 'Categorias e ranking';

    protected static ?string $navigationLabel = 'Categorias e ranking';

    protected static ?int $navigationSort = 5;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public function getSubheading(): ?string
    {
        return 'Edição já encerrada guarda os pontos de quando fechou. Esta tela vale para as próximas.';
    }

    public function mount(): void
    {
        $rachao = Rachao::atual()->load('tabelas');
        $dados = [
            'ranking_validade_meses' => $rachao->ranking_validade_meses,
            'ranking_melhores' => $rachao->ranking_melhores,
        ];

        foreach ($rachao->tabelas as $tabela) {
            foreach (['campeao', 'vice', 'semi', 'quartas', 'oitavas', 'grupos'] as $coluna) {
                $dados[$tabela->categoria->value.'_'.$coluna] = $tabela->{$coluna};
            }
        }

        $this->form->fill($dados);
    }

    public function form(Schema $schema): Schema
    {
        $blocos = [
            TextInput::make('ranking_validade_meses')->label('Validade, em meses')->numeric()->minValue(1)->required(),
            TextInput::make('ranking_melhores')->label('Melhores resultados')->numeric()->minValue(1)->required(),
        ];

        foreach (Categoria::cases() as $categoria) {
            $campos = [];

            foreach ([
                'campeao' => 'Campeão',
                'vice' => 'Vice',
                'semi' => 'Semifinal',
                'quartas' => 'Quartas',
                'oitavas' => 'Oitavas',
                'grupos' => 'Fase de grupos',
            ] as $coluna => $rotulo) {
                $campos[] = TextInput::make($categoria->value.'_'.$coluna)
                    ->label($rotulo)
                    ->numeric()
                    ->minValue(0)
                    ->required();
            }

            $blocos[] = Section::make($categoria->label())->schema($campos)->columns(3)->columnSpanFull();
        }

        return $schema->components($blocos)->statePath('data');
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('salvar')
                ->footer([
                    \Filament\Schemas\Components\Actions::make([
                        Action::make('salvar')->label('Salvar')->submit('salvar'),
                    ]),
                ]),
        ]);
    }

    public function salvar(): void
    {
        $dados = $this->form->getState();
        $rachao = Rachao::atual();
        $rachao->update([
            'ranking_validade_meses' => (int) $dados['ranking_validade_meses'],
            'ranking_melhores' => (int) $dados['ranking_melhores'],
        ]);

        foreach (Categoria::cases() as $categoria) {
            $tabela = $rachao->tabelas()->where('categoria', $categoria->value)->firstOrFail();
            $valores = [];

            foreach (['campeao', 'vice', 'semi', 'quartas', 'oitavas', 'grupos'] as $coluna) {
                $valores[$coluna] = (int) $dados[$categoria->value.'_'.$coluna];
            }

            $tabela->update($valores);
        }

        Notification::make()->title('Configuração salva')->success()->send();
    }
}
