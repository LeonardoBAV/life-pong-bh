<x-filament-panels::page>
    <p class="lp-nota">Valem as {{ $rachao->ranking_melhores }} maiores pontuações dos últimos {{ $rachao->ranking_validade_meses }} meses. No dia em que uma edição completa o prazo, ela sai da soma e continua no histórico.</p>

    @if ($linhas === [])
        <p>Ninguém tem ponto válido hoje.</p>
    @else
        <div style="overflow-x: auto">
            <table class="lp-tabela">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Atleta</th>
                        <th>Pontos</th>
                        <th>Entram na soma</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($linhas as $indice => $linha)
                        <tr>
                            <td>{{ $indice + 1 }}</td>
                            <td>{{ $linha->nome }}</td>
                            <td>{{ $linha->total }}</td>
                            <td>
                                @foreach ($linha->entraram as $pontuacao)
                                    <span>{{ \Illuminate\Support\Carbon::parse($pontuacao->data)->format('d/m/Y') }} ({{ $pontuacao->pontos }})</span>
                                @endforeach
                                @if ($linha->deFora !== [])
                                    <small>
                                        Fora das 8:
                                        @foreach ($linha->deFora as $pontuacao)
                                            {{ $pontuacao->pontos }}
                                        @endforeach
                                    </small>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <style>
        .lp-nota { margin-top: 0; color: light-dark(#57534e, #d6d3d1); }
        .lp-tabela { width: 100%; border-collapse: collapse; }
        .lp-tabela th, .lp-tabela td { text-align: left; padding: .55rem .4rem; border-bottom: 1px solid light-dark(#e7e5e4, #44403c); vertical-align: top; }
        .lp-tabela span { display: inline-block; margin-right: .45rem; }
        .lp-tabela small { display: block; color: light-dark(#78716c, #a8a29e); }
    </style>
</x-filament-panels::page>
