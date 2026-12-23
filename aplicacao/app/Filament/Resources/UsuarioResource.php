<?php

namespace App\Filament\Resources;

use App\Dominio\RegraDeJogo;
use App\Filament\Resources\UsuarioResource\Pages;
use App\Models\Usuario;
use App\Services\CadastroAtleta;
use App\Support\Telefone;
use BackedEnum;
use Closure;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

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
            TextInput::make('email')
                ->label('E-mail')
                ->email()
                ->maxLength(160)
                ->requiredWithout('telefone')
                ->unique(ignoreRecord: true)
                ->validationMessages([
                    'required_without' => 'Informe o e-mail ou o telefone.',
                ])
                ->helperText('Informe o e-mail ou o telefone para o login.'),
            TextInput::make('telefone')
                ->label('Telefone')
                ->tel()
                ->maxLength(30)
                ->requiredWithout('email')
                ->validationMessages([
                    'required_without' => 'Informe o e-mail ou o telefone.',
                ])
                ->rule(fn (?Usuario $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($record): void {
                    $telefone = Telefone::normalizar(is_string($value) ? $value : null);

                    if ($telefone === null) {
                        return;
                    }

                    $existe = Usuario::query()
                        ->where('telefone', $telefone)
                        ->when($record?->id, fn ($query, $usuarioId) => $query->whereKeyNot($usuarioId))
                        ->exists();

                    if ($existe) {
                        $fail('Este telefone já está em uso.');
                    }
                }),
            TextInput::make('password')
                ->label('Senha')
                ->password()
                ->revealable()
                ->required(fn (string $operation): bool => $operation === 'create')
                ->dehydrated(fn (?string $state): bool => filled($state))
                ->helperText('Na edição, deixe em branco para manter a senha.'),
            Toggle::make('admin')->label('Admin')->helperText('Só admin entra no painel de administração.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Nome')->searchable()->sortable(),
                TextColumn::make('email')->label('E-mail')->searchable(),
                TextColumn::make('telefone')->label('Telefone')->searchable(),
                IconColumn::make('admin')->label('Admin')->boolean(),
                TextColumn::make('atleta.nome')->label('Atleta'),
            ])
            ->defaultSort('name')
            ->modifyQueryUsing(fn ($query) => $query->with('atleta'))
            ->recordActions([
                EditAction::make()->label('Editar'),
                DeleteAction::make()
                    ->label('Remover')
                    ->modalHeading('Remover usuário')
                    ->modalDescription(fn (Usuario $record): string => $record->atleta
                        ? 'O usuário e o atleta ligado serão removidos. Se o atleta já participou de um evento, a remoção é bloqueada.'
                        : 'O usuário será removido.')
                    ->modalSubmitActionLabel('Remover')
                    ->successNotificationTitle('Usuário removido')
                    ->using(function (Usuario $record, DeleteAction $action): bool {
                        $ator = Auth::user();

                        try {
                            app(CadastroAtleta::class)->removerUsuario(
                                $record,
                                $ator instanceof Usuario ? $ator : null,
                            );
                        } catch (RegraDeJogo $excecao) {
                            Notification::make()->title($excecao->getMessage())->danger()->send();
                            $action->halt();
                        }

                        return true;
                    }),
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
