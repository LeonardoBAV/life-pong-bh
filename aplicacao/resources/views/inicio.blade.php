<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Rachão da Life Pong BH</title>
    <link rel="icon" href="{{ asset('favicon.png') }}">
    <style>
        :root {
            color-scheme: light dark;
            --lp-verde: #33f573;
            --lp-ciano: #0fc2ff;
            --lp-magenta: #f71a63;
            --lp-fundo: #f7f7f7;
            --lp-superficie: #ffffff;
            --lp-texto: #000000;
            --lp-texto-suave: #525252;
            --lp-linha: #e0e0e0;
        }
        @media (prefers-color-scheme: dark) {
            :root {
                --lp-fundo: #000000;
                --lp-superficie: #0d0d0d;
                --lp-texto: #ffffff;
                --lp-texto-suave: #b3b3b3;
                --lp-linha: #2a2a2a;
            }
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: grid;
            place-items: center;
            font-family: system-ui, sans-serif;
            background:
                radial-gradient(circle at 12% 8%, rgb(51 245 115 / .2), transparent 28%),
                radial-gradient(circle at 88% 10%, rgb(15 194 255 / .18), transparent 26%),
                radial-gradient(circle at 50% 100%, rgb(247 26 99 / .16), transparent 32%),
                var(--lp-fundo);
            color: var(--lp-texto);
        }
        main {
            width: min(28rem, calc(100% - 2rem));
            padding: 2rem 1.5rem 1.6rem;
            border: 1px solid var(--lp-linha);
            border-radius: 1.4rem;
            background: var(--lp-superficie);
            text-align: center;
            box-shadow: 0 18px 40px rgb(0 0 0 / .08);
        }
        img { width: 8.5rem; height: 8.5rem; }
        h1 { margin: 1rem 0 .4rem; font-size: 1.45rem; }
        p { margin: 0; color: var(--lp-texto-suave); line-height: 1.5; }
        nav { display: flex; flex-wrap: wrap; justify-content: center; gap: .75rem; margin-top: 1.5rem; }
        a {
            color: #000;
            background: var(--lp-verde);
            text-decoration: none;
            padding: .7rem 1rem;
            border-radius: 999px;
            font-weight: 650;
        }
        a.secundario {
            background: transparent;
            color: var(--lp-texto);
            border: 1px solid var(--lp-ciano);
        }
        .faixa {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            height: .35rem;
            margin: 1.4rem -1.5rem -1.6rem;
            overflow: hidden;
            border-radius: 0 0 1.4rem 1.4rem;
        }
        .faixa span:nth-child(1) { background: var(--lp-verde); }
        .faixa span:nth-child(2) { background: var(--lp-ciano); }
        .faixa span:nth-child(3) { background: var(--lp-magenta); }
    </style>
</head>
<body>
    <main>
        <img src="{{ asset('images/logo-life-pong.png') }}" alt="Life Pong">
        <h1>Rachão da Life Pong BH</h1>
        <p>Inscrição, grupos, chave e ranking do rachão de sexta.</p>
        <nav>
            <a href="{{ url('/admin') }}">Painel do admin</a>
            <a class="secundario" href="{{ url('/jogador') }}">Painel do jogador</a>
        </nav>
        <div class="faixa" aria-hidden="true"><span></span><span></span><span></span></div>
    </main>
</body>
</html>
