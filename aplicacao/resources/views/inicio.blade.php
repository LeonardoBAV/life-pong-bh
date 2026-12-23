@extends('layouts.publico')

@section('titulo', 'Rachão da Life Pong BH')

@section('conteudo')
    <section class="lp-hero">
        <p class="lp-kicker">Life Pong BH</p>
        <h1>Ranking do rachão e as edições da sexta</h1>
        <p>Consulte os cinco primeiros, a tabela completa e cada evento. Para jogar, abra a edição e toque em Inscrever.</p>
    </section>

    <section id="ranking" class="lp-secao">
        <div class="lp-secao-cabeca">
            <h2>Ranking</h2>
            <p>Valem as {{ $rachao->ranking_melhores }} maiores pontuações dos últimos {{ $rachao->ranking_validade_meses }} meses.</p>
        </div>

        @if ($top5 === [])
            <p class="lp-vazio">Ninguém tem ponto válido hoje.</p>
        @else
            <ol class="lp-top5">
                @foreach ($top5 as $indice => $linha)
                    @php
                        $posicao = $indice + 1;
                        $podio = match ($posicao) {
                            1 => 'ouro',
                            2 => 'prata',
                            3 => 'bronze',
                            default => null,
                        };
                    @endphp
                    <li @class(['lp-top-card', $podio])>
                        <span class="lp-posicao">{{ $posicao }}º</span>
                        <a href="{{ route('atletas.show', $linha->atletaId) }}">{{ $linha->nome }}</a>
                        <strong>{{ $linha->total }} <small>pts</small></strong>
                    </li>
                @endforeach
            </ol>

            <div class="lp-tabela-wrap">
                <table class="lp-tabela">
                    <thead>
                        <tr>
                            <th>Posição</th>
                            <th>Atleta</th>
                            <th>Resultados na soma</th>
                            <th class="lp-dir">Pontos</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($ranking as $indice => $linha)
                            @php
                                $posicao = $ranking->firstItem() + $indice;
                            @endphp
                            <tr>
                                <td data-rotulo="Posição">{{ $posicao }}º</td>
                                <td data-rotulo="Atleta">
                                    <a href="{{ route('atletas.show', $linha->atletaId) }}">{{ $linha->nome }}</a>
                                </td>
                                <td data-rotulo="Resultados na soma">{{ count($linha->entraram) }}</td>
                                <td class="lp-dir lp-pontos" data-rotulo="Pontos">{{ $linha->total }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @include('publico.paginacao', ['paginator' => $ranking, 'rotulo' => 'Paginação do ranking'])
        @endif
    </section>

    <section id="eventos" class="lp-secao">
        <div class="lp-secao-cabeca">
            <h2>Eventos</h2>
            <p>Abra a edição para ver inscrições, grupos, chave e placares.</p>
        </div>

        @if ($edicoes->isEmpty())
            <p class="lp-vazio">Nenhuma edição cadastrada ainda.</p>
        @else
            <div class="lp-tabela-wrap">
                <table class="lp-tabela">
                    <thead>
                        <tr>
                            <th>Nº</th>
                            <th>Data</th>
                            <th>Status</th>
                            <th>Categoria</th>
                            <th>Participantes</th>
                            <th>Campeão</th>
                            <th class="lp-dir">Consulta</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($edicoes as $edicao)
                            @php
                                $campeao = $edicao->pontuacoes->first()?->atleta?->nomeExibicao();
                            @endphp
                            <tr>
                                <td data-rotulo="Nº">{{ $edicao->numero }}</td>
                                <td data-rotulo="Data">{{ $edicao->data->format('d/m/Y') }}</td>
                                <td data-rotulo="Status">
                                    <span class="lp-selo">{{ $edicao->status->label() }}</span>
                                </td>
                                <td data-rotulo="Categoria">{{ $edicao->categoria?->label() ?? '—' }}</td>
                                <td data-rotulo="Participantes">
                                    <span class="lp-selo">{{ $edicao->participantes_count }}</span>
                                </td>
                                <td data-rotulo="Campeão">{{ $campeao ?? '—' }}</td>
                                <td class="lp-dir" data-rotulo="Consulta">
                                    <a href="{{ route('edicoes.show', $edicao) }}">Ver edição {{ $edicao->numero }}</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @include('publico.paginacao', ['paginator' => $edicoes, 'rotulo' => 'Paginação dos eventos'])
        @endif
    </section>
@endsection
