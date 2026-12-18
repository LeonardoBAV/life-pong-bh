<x-filament-panels::page>
    @if ($historico === null)
        <p class="lp-vazio">Seu usuário ainda não está ligado a um atleta. O admin faz esse vínculo.</p>
    @else
        <div class="lp-historico">
            <p class="lp-nota">{{ $nome }}</p>

            <div class="lp-resumo">
                <article>
                    <small>Títulos</small>
                    <strong>{{ $historico['titulos'] }}</strong>
                </article>
                <article>
                    <small>Vitórias</small>
                    <strong>{{ $historico['vitorias'] }}</strong>
                </article>
                <article>
                    <small>Derrotas</small>
                    <strong>{{ $historico['derrotas'] }}</strong>
                </article>
            </div>

            @if ($historico['linhas'] === [])
                <p class="lp-vazio">Nenhuma edição encerrada neste histórico.</p>
            @else
                <div class="lp-tabela-wrap">
                    <table class="lp-tabela">
                        <thead>
                            <tr>
                                <th>Edição</th>
                                <th>Data</th>
                                <th>Categoria</th>
                                <th>Colocação</th>
                                <th>Pontos</th>
                                <th>Ranking</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($historico['linhas'] as $linha)
                                <tr @class(['expirada' => $linha['expirada']])>
                                    <td data-rotulo="Edição">
                                        <strong>Edição {{ $linha['edicao'] }}</strong>
                                    </td>
                                    <td data-rotulo="Data">{{ \Illuminate\Support\Carbon::parse($linha['data'])->format('d/m/Y') }}</td>
                                    <td data-rotulo="Categoria">{{ $linha['categoria'] }}</td>
                                    <td data-rotulo="Colocação">
                                        <span @class(['lp-selo', $linha['colocacaoValor']])>{{ $linha['colocacao'] }}</span>
                                    </td>
                                    <td class="lp-pontos" data-rotulo="Pontos">{{ $linha['pontos'] }}</td>
                                    <td data-rotulo="Ranking">
                                        @if ($linha['expirada'])
                                            <span class="lp-selo fora">Fora da soma</span>
                                        @else
                                            <span class="lp-selo soma">Na soma</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    @endif

    <style>
        .lp-historico { display: grid; gap: 1rem; color: var(--lp-texto); }
        .lp-nota { margin: 0; color: var(--lp-texto-suave); }
        .lp-vazio { margin: 0; }
        .lp-resumo { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: .75rem; }
        .lp-resumo article {
            display: grid;
            gap: .2rem;
            padding: .9rem 1rem;
            border: 1px solid var(--lp-linha);
            border-radius: .9rem;
            background: var(--lp-superficie);
        }
        .lp-resumo small { color: var(--lp-texto-suave); font-size: .78rem; letter-spacing: .04em; text-transform: uppercase; }
        .lp-resumo strong { font-size: 1.55rem; font-variant-numeric: tabular-nums; line-height: 1; }
        .lp-resumo article:first-child { background: linear-gradient(180deg, var(--lp-destaque-fundo), var(--lp-superficie)); }
        .lp-resumo article:first-child strong { color: var(--lp-destaque-texto); }
        .lp-tabela-wrap { overflow-x: auto; border: 1px solid var(--lp-linha); border-radius: 1rem; background: var(--lp-superficie); box-shadow: 0 18px 40px rgb(0 0 0 / .08); }
        .lp-tabela { width: 100%; border-collapse: collapse; min-width: 38rem; }
        .lp-tabela th, .lp-tabela td { text-align: left; padding: .85rem 1rem; border-bottom: 1px solid var(--lp-linha); vertical-align: middle; }
        .lp-tabela th { font-size: .74rem; letter-spacing: .08em; text-transform: uppercase; color: var(--lp-texto-suave); background: var(--lp-superficie-2); }
        .lp-tabela tbody tr:last-child td { border-bottom: 0; }
        .lp-tabela tbody tr:hover { background: var(--lp-hover); }
        .lp-tabela tbody tr.expirada { opacity: .72; }
        .lp-pontos { font-weight: 750; font-variant-numeric: tabular-nums; }
        .lp-selo { display: inline-flex; border-radius: 999px; padding: .18rem .55rem; font-size: .78rem; font-weight: 700; background: var(--lp-superficie-2); }
        .lp-selo.campeao, .lp-selo.soma { background: var(--lp-destaque-fundo); color: var(--lp-destaque-texto); }
        .lp-selo.vice { background: var(--lp-info-fundo); color: var(--lp-info-texto); }
        .lp-selo.fora { background: var(--lp-alerta-fundo); color: var(--lp-alerta-texto); }
        @media (max-width: 720px) {
            .lp-resumo { grid-template-columns: 1fr; }
            .lp-tabela { min-width: 0; }
            .lp-tabela thead { display: none; }
            .lp-tabela, .lp-tabela tbody, .lp-tabela tr, .lp-tabela td { display: block; width: auto; }
            .lp-tabela tr { padding: .85rem 1rem; }
            .lp-tabela td { display: flex; justify-content: space-between; align-items: center; gap: .75rem; border: 0; padding: .28rem 0; }
            .lp-tabela td::before { content: attr(data-rotulo); color: var(--lp-texto-suave); font-size: .72rem; letter-spacing: .06em; text-transform: uppercase; }
        }
    </style>
</x-filament-panels::page>
