<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AtletaResource\Pages;
use App\Models\Atleta;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class AtletaResource extends Resource
{
    protected static ?string $model = Atleta::class;

    protected static ?string $slug = 'atletas';

    protected static ?string $modelLabel = 'atleta';

    protected static ?string $pluralModelLabel = 'atletas';

    protected static ?string $navigationLabel = 'Atletas';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'nome';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('nome')->label('Nome')->required()->maxLength(120),
            TextInput::make('apelido')->label('Apelido')->maxLength(60),
            TextInput::make('telefone')->label('Telefone')->tel()->maxLength(30),
            Toggle::make('ativo')->label('Ativo')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nome')->label('Nome')->searchable()->sortable(),
                TextColumn::make('apelido')->label('Apelido')->searchable(),
                TextColumn::make('telefone')->label('Telefone'),
                IconColumn::make('ativo')->label('Ativo')->boolean(),
            ])
            ->defaultSort('nome')
            ->recordUrl(fn (Atleta $record): string => static::getUrl('view', ['record' => $record]))
            ->recordActions([
                ViewAction::make()->label('Histórico'),
                EditAction::make()->label('Editar'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAtletas::route('/'),
            'create' => Pages\CreateAtleta::route('/criar'),
            'view' => Pages\ViewAtleta::route('/{record}'),
            'edit' => Pages\EditAtleta::route('/{record}/editar'),
        ];
    }
}
