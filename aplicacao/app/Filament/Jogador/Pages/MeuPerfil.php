<?php

namespace App\Filament\Jogador\Pages;

use App\Dominio\RegraDeJogo;
use App\Models\Usuario;
use App\Services\CadastroAtleta;
use App\Support\Telefone;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class MeuPerfil extends Page
{
    protected static ?string $slug = 'meu-perfil';

    protected static ?string $title = 'Meu perfil';

    protected static ?string $navigationLabel = 'Meu perfil';

    protected static ?int $navigationSort = 4;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserCircle;

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        $usuario = Auth::user();

        return $usuario instanceof Usuario && $usuario->atleta()->exists();
    }

    public function getSubheading(): ?string
    {
        return 'Atualize seus dados e a senha de acesso ao painel.';
    }

    public function mount(): void
    {
        $usuario = Auth::user();
        $atleta = $usuario instanceof Usuario ? $usuario->atleta : null;

        if ($atleta === null) {
            abort(403);
        }

        $this->form->fill([
            'nome' => $atleta->nome,
            'email' => $usuario->email,
            'apelido' => $atleta->apelido,
            'telefone' => $usuario->telefone ?? $atleta->telefone,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        $usuario = Auth::user();
        $usuarioId = $usuario instanceof Usuario ? $usuario->id : null;

        return $schema
            ->components([
                TextInput::make('nome')->label('Nome')->required()->maxLength(120),
                TextInput::make('email')
                    ->label('E-mail')
                    ->email()
                    ->required()
                    ->maxLength(160),
                TextInput::make('apelido')->label('Apelido')->maxLength(60),
                TextInput::make('telefone')
                    ->label('Telefone')
                    ->tel()
                    ->maxLength(30)
                    ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail) use ($usuarioId): void {
                        $telefone = Telefone::normalizar(is_string($value) ? $value : null);

                        if ($telefone === null) {
                            return;
                        }

                        $existe = Usuario::query()
                            ->where('telefone', $telefone)
                            ->when($usuarioId, fn ($query) => $query->whereKeyNot($usuarioId))
                            ->exists();

                        if ($existe) {
                            $fail('Este telefone já está em uso.');
                        }
                    }),
                Section::make('Senha')
                    ->description('Preencha só se quiser trocar a senha.')
                    ->schema([
                        TextInput::make('senha_atual')
                            ->label('Senha atual')
                            ->password()
                            ->revealable()
                            ->dehydrated(false)
                            ->required(fn (Get $get): bool => filled($get('password'))),
                        TextInput::make('password')
                            ->label('Nova senha')
                            ->password()
                            ->revealable()
                            ->minLength(8)
                            ->same('password_confirmation')
                            ->dehydrated(fn (?string $state): bool => filled($state)),
                        TextInput::make('password_confirmation')
                            ->label('Confirmar nova senha')
                            ->password()
                            ->revealable()
                            ->dehydrated(false),
                    ])
                    ->columnSpanFull(),
            ])
            ->statePath('data');
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('salvar')
                ->footer([
                    Actions::make([
                        Action::make('salvar')->label('Salvar')->submit('salvar'),
                    ]),
                ]),
        ]);
    }

    public function salvar(): void
    {
        $usuario = Auth::user();

        if (! $usuario instanceof Usuario) {
            abort(403);
        }

        $atleta = $usuario->atleta;

        if ($atleta === null) {
            abort(403);
        }

        $this->form->validate();
        $dados = $this->form->getState();

        if (filled($dados['password'] ?? null)) {
            $senhaAtual = (string) ($this->data['senha_atual'] ?? '');

            if (! Hash::check($senhaAtual, $usuario->password)) {
                throw ValidationException::withMessages([
                    'data.senha_atual' => 'A senha atual não confere.',
                ]);
            }
        }

        try {
            $atleta = app(CadastroAtleta::class)->atualizar($atleta, $dados);
        } catch (RegraDeJogo $excecao) {
            Notification::make()->title($excecao->getMessage())->danger()->send();

            return;
        }

        $usuario = $atleta->usuario;

        $this->form->fill([
            'nome' => $atleta->nome,
            'email' => $usuario?->email,
            'apelido' => $atleta->apelido,
            'telefone' => $usuario?->telefone ?? $atleta->telefone,
            'password' => null,
            'senha_atual' => null,
            'password_confirmation' => null,
        ]);

        Notification::make()->title('Perfil atualizado')->success()->send();
    }
}
