<?php

namespace App\Services;

use App\Dominio\RegraDeJogo;
use App\Models\Atleta;
use App\Models\Usuario;
use App\Support\Telefone;
use Illuminate\Support\Facades\DB;

class CadastroAtleta
{
    /**
     * @param  array{nome: string, email: string, apelido?: string|null, telefone?: string|null, password?: string|null, ativo?: bool}  $dados
     */
    public function criar(array $dados): Atleta
    {
        return DB::transaction(function () use ($dados): Atleta {
            $nome = $this->nome($dados);
            [$email, $telefone] = $this->identificadores($dados);

            $usuario = $this->usuarioExistente($email, $telefone);

            if ($usuario?->atleta) {
                throw new RegraDeJogo('Já existe um atleta com este e-mail ou telefone.');
            }

            $senha = filled($dados['password'] ?? null) ? (string) $dados['password'] : null;

            if (! $usuario && $senha === null) {
                throw new RegraDeJogo('Informe a senha do atleta.');
            }

            if ($usuario) {
                $this->garantirIdentificadoresLivres($email, $telefone, $usuario->id);
                $this->preencherUsuario($usuario, $nome, $email, $telefone ?? $usuario->telefone, $senha);
            } else {
                $this->garantirIdentificadoresLivres($email, $telefone);
                $usuario = Usuario::query()->create([
                    'name' => $nome,
                    'email' => $email,
                    'telefone' => $telefone,
                    'password' => $senha,
                    'admin' => false,
                ]);
            }

            return Atleta::query()->create([
                'usuario_id' => $usuario->id,
                'nome' => $nome,
                'apelido' => $this->apelido($dados),
                'telefone' => $telefone,
                'ativo' => (bool) ($dados['ativo'] ?? true),
            ]);
        });
    }

    /**
     * @param  array{nome: string, email: string, apelido?: string|null, telefone?: string|null, password?: string|null, ativo?: bool}  $dados
     */
    public function atualizar(Atleta $atleta, array $dados): Atleta
    {
        return DB::transaction(function () use ($atleta, $dados): Atleta {
            $usuario = $atleta->usuario;

            if (! $usuario) {
                throw new RegraDeJogo('Todo atleta precisa de um usuário.');
            }

            $nome = $this->nome($dados);
            [$email, $telefone] = $this->identificadores($dados);
            $this->garantirIdentificadoresLivres($email, $telefone, $usuario->id);

            $senha = filled($dados['password'] ?? null) ? (string) $dados['password'] : null;
            $this->preencherUsuario($usuario, $nome, $email, $telefone, $senha);

            $atleta->update([
                'nome' => $nome,
                'apelido' => $this->apelido($dados),
                'telefone' => $telefone,
                'ativo' => array_key_exists('ativo', $dados) ? (bool) $dados['ativo'] : $atleta->ativo,
            ]);

            return $atleta->fresh(['usuario']);
        });
    }

    public function removerUsuario(Usuario $usuario, ?Usuario $ator = null): void
    {
        if ($ator !== null && $ator->is($usuario)) {
            throw new RegraDeJogo('Você não pode remover a própria conta.');
        }

        DB::transaction(function () use ($usuario): void {
            $usuario = Usuario::query()->whereKey($usuario->id)->lockForUpdate()->firstOrFail();
            $atleta = $usuario->atleta()->lockForUpdate()->first();

            if ($atleta !== null && $atleta->participouDeEvento()) {
                throw new RegraDeJogo('Este atleta já participou de um evento e não pode ser removido.');
            }

            $atleta?->delete();
            $usuario->delete();
        });
    }

    /**
     * @param  array<string, mixed>  $dados
     */
    private function nome(array $dados): string
    {
        $nome = trim((string) ($dados['nome'] ?? ''));

        if ($nome === '') {
            throw new RegraDeJogo('Informe o nome do atleta.');
        }

        return $nome;
    }

    /**
     * @param  array<string, mixed>  $dados
     */
    private function apelido(array $dados): ?string
    {
        return filled($dados['apelido'] ?? null) ? trim((string) $dados['apelido']) : null;
    }

    /**
     * @param  array<string, mixed>  $dados
     * @return array{0: string, 1: string|null}
     */
    private function identificadores(array $dados): array
    {
        $email = filled($dados['email'] ?? null) ? mb_strtolower(trim((string) $dados['email'])) : null;

        if ($email === null || $email === '') {
            throw new RegraDeJogo('Informe o e-mail do atleta.');
        }

        $telefone = Telefone::normalizar(filled($dados['telefone'] ?? null) ? (string) $dados['telefone'] : null);

        return [$email, $telefone];
    }

    private function usuarioExistente(?string $email, ?string $telefone): ?Usuario
    {
        $porEmail = $email ? Usuario::query()->where('email', $email)->first() : null;
        $porTelefone = $telefone ? Usuario::query()->where('telefone', $telefone)->first() : null;

        if ($porEmail && $porTelefone && $porEmail->id !== $porTelefone->id) {
            throw new RegraDeJogo('O e-mail e o telefone pertencem a usuários diferentes.');
        }

        return $porEmail ?? $porTelefone;
    }

    private function garantirIdentificadoresLivres(?string $email, ?string $telefone, ?int $ignorarUsuarioId = null): void
    {
        if ($email !== null) {
            $existe = Usuario::query()
                ->where('email', $email)
                ->when($ignorarUsuarioId, fn ($query) => $query->whereKeyNot($ignorarUsuarioId))
                ->exists();

            if ($existe) {
                throw new RegraDeJogo('Este e-mail já está em uso.');
            }
        }

        if ($telefone !== null) {
            $existe = Usuario::query()
                ->where('telefone', $telefone)
                ->when($ignorarUsuarioId, fn ($query) => $query->whereKeyNot($ignorarUsuarioId))
                ->exists();

            if ($existe) {
                throw new RegraDeJogo('Este telefone já está em uso.');
            }
        }
    }

    private function preencherUsuario(Usuario $usuario, string $nome, string $email, ?string $telefone, ?string $senha): void
    {
        $usuario->name = $nome;
        $usuario->email = $email;
        $usuario->telefone = $telefone;

        if ($senha !== null) {
            $usuario->password = $senha;
        }

        $usuario->save();
    }
}
