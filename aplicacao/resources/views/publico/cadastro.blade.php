@extends('layouts.publico')

@section('titulo', 'Cadastro · Rachão da Life Pong BH')

@section('conteudo')
    <section class="lp-secao lp-acesso">
        <div class="lp-secao-cabeca">
            <h1>Criar conta</h1>
            @if ($edicao)
                <p>Cadastre-se para se inscrever em {{ $edicao->titulo() }}.</p>
            @else
                <p>O e-mail é obrigatório. Depois você entra com o e-mail ou o telefone.</p>
            @endif
        </div>

        <form method="POST" action="{{ route('acesso.registrar') }}" class="lp-form">
            @csrf
            <label>
                Nome
                <input type="text" name="nome" value="{{ old('nome') }}" required maxlength="120" autocomplete="name" autofocus>
            </label>
            @error('nome')
                <p class="lp-aviso">{{ $message }}</p>
            @enderror

            <label>
                E-mail
                <input type="email" name="email" value="{{ old('email') }}" required maxlength="160" autocomplete="email">
            </label>
            @error('email')
                <p class="lp-aviso">{{ $message }}</p>
            @enderror

            <label>
                Apelido
                <input type="text" name="apelido" value="{{ old('apelido') }}" maxlength="60" autocomplete="nickname">
            </label>
            @error('apelido')
                <p class="lp-aviso">{{ $message }}</p>
            @enderror

            <label>
                Telefone
                <input type="tel" name="telefone" value="{{ old('telefone') }}" maxlength="30" autocomplete="tel">
            </label>
            @error('telefone')
                <p class="lp-aviso">{{ $message }}</p>
            @enderror

            <label>
                Senha
                <input type="password" name="password" required minlength="8" autocomplete="new-password">
            </label>
            @error('password')
                <p class="lp-aviso">{{ $message }}</p>
            @enderror

            <label>
                Confirmar senha
                <input type="password" name="password_confirmation" required minlength="8" autocomplete="new-password">
            </label>

            <button type="submit" class="lp-botao">Cadastrar e continuar</button>
        </form>

        <p class="lp-nota">Já tem conta? <a href="{{ url('/jogador/login') }}">Entrar</a>.</p>
    </section>
@endsection
