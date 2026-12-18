<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Rachão da Life Pong BH</title>
    <style>
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; font-family: Georgia, "Times New Roman", serif; background: #1c1917; color: #fafaf9; }
        main { width: min(32rem, calc(100% - 2rem)); }
        p { color: #d6d3d1; line-height: 1.5; }
        nav { display: flex; gap: 0.75rem; margin-top: 1.5rem; }
        a { color: #1c1917; background: #fdba74; text-decoration: none; padding: 0.7rem 1rem; border-radius: 999px; font-family: system-ui, sans-serif; font-weight: 650; }
        a.secundario { background: transparent; color: #fdba74; border: 1px solid #fdba74; }
    </style>
</head>
<body>
    <main>
        <h1>Rachão da Life Pong BH</h1>
        <p>Inscrição, grupos, chave e ranking do rachão de sexta.</p>
        <nav>
            <a href="{{ url('/admin') }}">Painel do admin</a>
            <a class="secundario" href="{{ url('/jogador') }}">Painel do jogador</a>
        </nav>
    </main>
</body>
</html>
