<?php

namespace App\Filament\Resources;

use App\Filament\Resources\UsuarioResource\Pages;
use App\Models\Atleta;
use App\Models\Usuario;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class UsuarioResource extends Resource
{
    protected static ?string $model = Usuario::class;

    protected static ?string $slug = 'usuarios';

    protected static ?string $modelLabel = 'usuário';

    protected static ?string $pluralModelLabel = 'usuários';

    protected static ?string $navigationLabel = 'Usuários';

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'name';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUser;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nome')->required()->maxLength(120),
            TextInput::make('email')->label('E-mail')->email()->required()->maxLength(160)->unique(ignoreRecord: true),
            TextInput::make('password')
                ->label('Senha')
                ->password()
                ->revealable()
                ->required(fn (string $operation): bool => $operation === 'create')
                ->dehydrated(fn (?string $state): bool => filled($state))
                ->helperText('No edição, deixe em branco para manter a senha.'),
            Toggle::make('admin')->label('Admin')->helperText('Só admin entra no painel de administração.'),
            Select::make('atleta_id')
                ->label('Atleta ligado')
                ->searchable()
                ->options(fn (): array => Atleta::query()->orderBy('nome')->pluck('nome', 'id')->all())
                ->helperText('Um usuário liga a no máximo um atleta. A súmula do jogador vale só para os jogos desse atleta.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Nome')->searchable()->sortable(),
                TextColumn::make('email')->label('E-mail')->searchable(),
                IconColumn::make('admin')->label('Admin')->boolean(),
                TextColumn::make('atleta.nome')->label('Atleta'),
            ])
            ->defaultSort('name')
            ->modifyQueryUsing(fn ($query) => $query->with('atleta'))
            ->recordActions([
                EditAction::make()->label('Editar'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUsuarios::route('/'),
            'create' => Pages\CreateUsuario::route('/criar'),
            'edit' => Pages\EditUsuario::route('/{record}/editar'),
        ];
    }
}
