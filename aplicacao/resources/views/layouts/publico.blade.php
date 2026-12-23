<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('titulo', 'Rachão da Life Pong BH')</title>
    <meta name="description" content="@yield('descricao', 'Ranking do rachão e as edições da Life Pong BH.')">
    <meta property="og:title" content="@yield('titulo', 'Rachão da Life Pong BH')">
    <meta property="og:description" content="@yield('descricao', 'Ranking do rachão e as edições da Life Pong BH.')">
    <meta property="og:type" content="website">
    <meta property="og:image" content="{{ asset('images/logo-life-pong.png') }}">
    <link rel="icon" href="{{ asset('favicon.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="lp-publico">
    <header class="lp-topo">
        <a class="lp-marca" href="{{ route('inicio') }}">
            <img src="{{ asset('images/logo-life-pong.png') }}" alt="Life Pong">
            <span>
                <strong>Rachão da Life Pong BH</strong>
                <small>Toda sexta, ranking e chave no estilo WTT</small>
            </span>
        </a>
        <nav class="lp-nav" aria-label="Atalhos">
            <a class="lp-botao secundario" href="{{ url('/jogador') }}">Painel do atleta</a>
            <a class="lp-botao" href="{{ url('/admin') }}">Painel do admin</a>
        </nav>
    </header>

    <main>
        @yield('conteudo')
    </main>

    <footer class="lp-rodape">
        <div class="lp-faixa" aria-hidden="true"><span></span><span></span><span></span></div>
        <p>Visitante consulta ranking e eventos. Inscrição no rachão pede a conta do atleta.</p>
    </footer>
</body>
</html>
