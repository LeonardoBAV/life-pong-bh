<?php

namespace App\Filament\Jogador\Resources;

use App\Enums\Categoria;
use App\Enums\ModeloGrupos;
use App\Enums\StatusEdicao;
use App\Filament\Jogador\Resources\EdicaoResource\Pages;
use App\Models\Edicao;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class EdicaoResource extends Resource
{
    protected static ?string $model = Edicao::class;

    protected static ?string $slug = 'edicoes';

    protected static ?string $modelLabel = 'rachão';

    protected static ?string $pluralModelLabel = 'rachões';

    protected static ?string $navigationLabel = 'Rachões';

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendar;

    public static function canCreate(): bool
    {
        return false;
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
            ])
            ->defaultSort('data', 'desc')
            ->recordUrl(fn (Edicao $record): string => static::getUrl('view', ['record' => $record]))
            ->recordActions([
                ViewAction::make()->label('Abrir'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListEdicoes::route('/'),
            'view' => Pages\ViewEdicao::route('/{record}'),
        ];
    }
}
