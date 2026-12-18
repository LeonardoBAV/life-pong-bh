<x-filament-panels::page>
    @if ($historico === null)
        <p>Seu usuário ainda não está ligado a um atleta. O admin faz esse vínculo.</p>
    @else
        <p class="lp-nota">{{ $nome }} · {{ $historico['titulos'] }} títulos · {{ $historico['vitorias'] }} vitórias · {{ $historico['derrotas'] }} derrotas</p>

        @if ($historico['linhas'] === [])
            <p>Nenhuma edição encerrada neste histórico.</p>
        @else
            <table class="lp-tabela">
                <thead>
                    <tr>
                        <th>Edição</th>
                        <th>Data</th>
                        <th>Categoria</th>
                        <th>Colocação</th>
                        <th>Pontos</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($historico['linhas'] as $linha)
                        <tr>
                            <td>{{ $linha['edicao'] }}</td>
                            <td>{{ \Illuminate\Support\Carbon::parse($linha['data'])->format('d/m/Y') }}</td>
                            <td>{{ $linha['categoria'] }}</td>
                            <td>{{ $linha['colocacao'] }}</td>
                            <td>
                                {{ $linha['pontos'] }}
                                @if ($linha['expirada'])
                                    <small>fora da soma</small>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    @endif

    <style>
        .lp-nota { margin-top: 0; }
        .lp-tabela { width: 100%; border-collapse: collapse; }
        .lp-tabela th, .lp-tabela td { text-align: left; padding: .55rem .4rem; border-bottom: 1px solid light-dark(#e7e5e4, #44403c); }
        .lp-tabela small { display: block; color: light-dark(#78716c, #a8a29e); }
    </style>
</x-filament-panels::page>
