<?php

namespace App\Filament\Resources;

use App\Enums\Categoria;
use App\Enums\Colocacao;
use App\Enums\ModeloGrupos;
use App\Enums\StatusEdicao;
use App\Filament\Resources\EdicaoResource\Pages;
use App\Models\Edicao;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class EdicaoResource extends Resource
{
    protected static ?string $model = Edicao::class;

    protected static ?string $slug = 'edicoes';

    protected static ?string $modelLabel = 'edição';

    protected static ?string $pluralModelLabel = 'edições';

    protected static ?string $navigationLabel = 'Edições';

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendar;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            DatePicker::make('data')
                ->label('Sexta-feira')
                ->required()
                ->native(true)
                ->displayFormat('d/m/Y')
                ->helperText('A data da edição é a sexta do rachão.'),
            TextInput::make('max_jogadores')
                ->label('Teto de confirmados')
                ->numeric()
                ->minValue(4)
                ->default(16)
                ->required(),
            Select::make('modelo_grupos')
                ->label('Modelo de grupos')
                ->options(collect(ModeloGrupos::cases())->mapWithKeys(
                    fn (ModeloGrupos $modelo): array => [$modelo->value => $modelo->label()],
                )->all())
                ->default(ModeloGrupos::TriosEDuplas->value)
                ->required(),
            TextInput::make('local')->label('Local')->maxLength(120),
            Textarea::make('observacao')->label('Observação')->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('numero')->label('Nº')->sortable(),
                TextColumn::make('data')->label('Data')->date('d/m/Y')->sortable(),
                TextColumn::make('status')->label('Status')->badge()->formatStateUsing(
                    fn (StatusEdicao $state): string => $state->label(),
                ),
                TextColumn::make('categoria')->label('Categoria')->formatStateUsing(
                    fn (?Categoria $state): string => $state?->label() ?? '—',
                ),
                TextColumn::make('modelo_grupos')->label('Modelo')->formatStateUsing(
                    fn (ModeloGrupos $state): string => $state->label(),
                ),
                TextColumn::make('campeao')->label('Campeão')->getStateUsing(function (Edicao $record): string {
                    $pontuacao = $record->pontuacoes->first(
                        fn ($item): bool => $item->colocacao === Colocacao::Campeao,
                    );

                    return $pontuacao?->atleta?->nomeExibicao() ?? '—';
                }),
            ])
            ->defaultSort('data', 'desc')
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('pontuacoes.atleta'))
            ->recordUrl(fn (Edicao $record): string => static::getUrl('view', ['record' => $record]))
            ->recordActions([
                ViewAction::make()->label('Abrir'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListEdicoes::route('/'),
            'create' => Pages\CreateEdicao::route('/criar'),
            'view' => Pages\ViewEdicao::route('/{record}'),
        ];
    }
}
