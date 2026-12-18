@extends('layouts.publico')

@section('titulo', $nome.' · Rachão da Life Pong BH')

@section('conteudo')
    <p class="lp-voltar"><a href="{{ route('inicio') }}#ranking">Voltar ao ranking</a></p>

    <section class="lp-secao">
        <div class="lp-secao-cabeca">
            <h1>{{ $nome }}</h1>
            <p>Histórico público do atleta no rachão.</p>
        </div>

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
                                    @if (isset($edicaoIds[$linha['edicao']]))
                                        <a href="{{ route('edicoes.show', $edicaoIds[$linha['edicao']]) }}">Edição {{ $linha['edicao'] }}</a>
                                    @else
                                        <strong>Edição {{ $linha['edicao'] }}</strong>
                                    @endif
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
    </section>
@endsection
