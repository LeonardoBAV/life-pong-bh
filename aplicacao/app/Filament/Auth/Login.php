<?php

namespace App\Filament\Auth;

use App\Support\Telefone;
use Filament\Auth\Pages\Login as LoginBase;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\ValidationException;
use SensitiveParameter;

class Login extends LoginBase
{
    protected function getEmailFormComponent(): Component
    {
        return TextInput::make('email')
            ->label('E-mail ou telefone')
            ->required()
            ->autocomplete()
            ->autofocus();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function getCredentialsFromFormData(#[SensitiveParameter] array $data): array
    {
        $identificador = trim((string) ($data['email'] ?? ''));

        if (Telefone::pareceEmail($identificador)) {
            return [
                'email' => mb_strtolower($identificador),
                'password' => $data['password'],
            ];
        }

        $telefone = Telefone::normalizar($identificador);

        if ($telefone === null) {
            throw ValidationException::withMessages([
                'data.email' => __('filament-panels::auth/pages/login.messages.failed'),
            ]);
        }

        return [
            'telefone' => $telefone,
            'password' => $data['password'],
        ];
    }

    protected function throwFailureValidationException(): never
    {
        throw ValidationException::withMessages([
            'data.email' => __('filament-panels::auth/pages/login.messages.failed'),
        ]);
    }

    public function getTitle(): string|Htmlable
    {
        if (filled($this->userUndertakingMultiFactorAuthentication)) {
            return parent::getTitle();
        }

        return match ($this->papel()) {
            'admin' => 'Login do administrador',
            'jogador' => 'Login do atleta',
            default => parent::getTitle(),
        };
    }

    public function getHeading(): string|Htmlable|null
    {
        if (filled($this->userUndertakingMultiFactorAuthentication)) {
            return parent::getHeading();
        }

        return match ($this->papel()) {
            'admin' => 'Login do administrador',
            'jogador' => 'Login do atleta',
            default => parent::getHeading(),
        };
    }

    public function getSubheading(): string|Htmlable|null
    {
        if (filled($this->userUndertakingMultiFactorAuthentication) || filament()->hasRegistration()) {
            return parent::getSubheading();
        }

        return match ($this->papel()) {
            'admin' => 'Conta de quem organiza o rachão.',
            'jogador' => new HtmlString(
                '<span class="lp-login-intro">Conta do atleta. Use o e-mail ou o telefone cadastrado.</span>'
                .'<span class="lp-login-cadastro-cta">Ainda não tem conta? '
                .'<a class="lp-login-cadastro-link" href="'.e(route('acesso.cadastro')).'">Cadastre-se aqui</a></span>'
            ),
            default => parent::getSubheading(),
        };
    }

    private function papel(): ?string
    {
        $painel = Filament::getCurrentPanel()?->getId();

        return in_array($painel, ['admin', 'jogador'], true) ? $painel : null;
    }
}
