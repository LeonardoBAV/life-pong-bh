@extends('layouts.publico')

@section('titulo', $edicao->titulo().' · Rachão da Life Pong BH')

@section('descricao', $edicao->titulo().' · '.$painel['status'].($painel['local'] ? ' · '.$painel['local'] : '').' · '.$painel['confirmados'].'/'.$painel['max'].' confirmados')

@section('conteudo')
    <p class="lp-voltar"><a href="{{ route('inicio') }}#eventos">Voltar aos eventos</a></p>

    <section class="lp-secao">
        <div class="lp-secao-cabeca">
            <h1>{{ $edicao->titulo() }}</h1>
            <p>
                {{ $painel['status'] }}
                · {{ $painel['modelo'] }}
                · teto {{ $painel['max'] }}
                · {{ $painel['confirmados'] }} confirmados
                @if ($painel['espera'])
                    · {{ $painel['espera'] }} na espera
                @endif
                @if ($painel['categoria'])
                    · {{ $painel['categoria'] }}
                @endif
                @if ($painel['local'])
                    · {{ $painel['local'] }}
                @endif
                @if ($painel['campeao'])
                    · campeão {{ $painel['campeao'] }}
                @endif
            </p>
        </div>

        @if (session('sucesso'))
            <p class="lp-sucesso">{{ session('sucesso') }}</p>
        @endif

        @if (session('erro'))
            <p class="lp-aviso">{{ session('erro') }}</p>
        @endif

        @if ($aba === 'inscricoes')
            <div class="lp-inscricao-acao">
                @if ($inscrito)
                    @unless (session('sucesso'))
                        <p class="lp-sucesso">Você está inscrito.</p>
                    @endunless
                    <a class="lp-botao secundario" href="{{ url('/jogador') }}">Cancelar no painel</a>
                @elseif ($naEspera)
                    @unless (session('sucesso'))
                        <p class="lp-nota">Você está na lista de espera.</p>
                    @endunless
                    <a class="lp-botao secundario" href="{{ url('/jogador') }}">Cancelar no painel</a>
                @elseif ($painel['inscricoesAbertas'])
                    @if ($autenticado && ! $temAtleta)
                        <p class="lp-aviso">Sua conta ainda não está ligada a um atleta.</p>
                    @else
                        <form method="POST" action="{{ route('edicoes.inscricao.store', $edicao) }}">
                            @csrf
                            <button type="submit" class="lp-botao">
                                {{ $painel['vagas'] > 0 ? 'Inscrever' : 'Entrar na lista de espera' }}
                            </button>
                        </form>
                        <p class="lp-nota">
                            @if ($painel['vagas'] > 0)
                                {{ $painel['vagas'] }} {{ $painel['vagas'] === 1 ? 'vaga restante' : 'vagas restantes' }}.
                            @else
                                A lista de confirmados está cheia. O próximo clique entra na espera.
                            @endif
                        </p>
                    @endif
                @endif
            </div>
        @endif

        <nav class="lp-abas" aria-label="Abas da edição">
            <a href="{{ route('edicoes.show', ['edicao' => $edicao, 'aba' => 'inscricoes']) }}" @class(['ativa' => $aba === 'inscricoes'])>Inscrições</a>
            <a href="{{ route('edicoes.show', ['edicao' => $edicao, 'aba' => 'grupos']) }}" @class(['ativa' => $aba === 'grupos'])>Grupos</a>
            <a href="{{ route('edicoes.show', ['edicao' => $edicao, 'aba' => 'draw']) }}" @class(['ativa' => $aba === 'draw'])>Draw</a>
        </nav>

        @if ($aba === 'inscricoes')
            @if ($painel['grade'])
                <p class="lp-nota">Com {{ $painel['confirmados'] }} confirmados, este modelo produz {{ $painel['grade'] }}.</p>
            @endif

            @if ($painel['observacao'])
                <p class="lp-nota">{{ $painel['observacao'] }}</p>
            @endif

            @php
                $confirmados = array_values(array_filter($painel['inscricoes'], fn (array $inscricao): bool => $inscricao['confirmado']));
                $espera = array_values(array_filter($painel['inscricoes'], fn (array $inscricao): bool => $inscricao['espera']));
                $outros = array_values(array_filter($painel['inscricoes'], fn (array $inscricao): bool => ! $inscricao['confirmado'] && ! $inscricao['espera']));
            @endphp

            @if ($painel['inscricoes'] === [])
                <p class="lp-vazio">Ninguém inscrito ainda.</p>
            @else
                @include('publico.inscricoes', ['titulo' => 'Confirmados', 'inscricoes' => $confirmados, 'vazio' => 'Ninguém confirmado ainda.'])
                @if ($espera !== [])
                    @include('publico.inscricoes', ['titulo' => 'Lista de espera', 'inscricoes' => $espera, 'vazio' => null])
                @endif
                @if ($outros !== [])
                    @include('publico.inscricoes', ['titulo' => 'Ausentes', 'inscricoes' => $outros, 'vazio' => null])
                @endif
            @endif
        @endif

        @if ($aba === 'grupos')
            @if ($painel['grupos'] === [])
                <p class="lp-vazio">Os grupos aparecem depois do sorteio.</p>
            @else
                <div class="lp-grupos">
                    @foreach ($painel['grupos'] as $grupo)
                        <section>
                            <h2>Grupo {{ $grupo['letra'] }}</h2>
                            <ul>
                                @foreach ($grupo['atletas'] as $atleta)
                                    <li>
                                        <a href="{{ route('atletas.show', $atleta['atletaId']) }}">{{ $atleta['nome'] }}</a>
                                        @if ($atleta['pote'])
                                            <small>pote {{ $atleta['pote'] }}@if ($atleta['ranking']) · ranking {{ $atleta['ranking'] }}@endif</small>
                                        @else
                                            <small>sem ranking</small>
                                        @endif
                                        @if ($atleta['classifica'] === false)
                                            <small>Eliminado na fase de grupos</small>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>

                            @foreach ($grupo['jogos'] as $jogo)
                                <div class="lp-jogo">
                                    <div class="lp-confronto">
                                        <strong>{{ $jogo['nomeA'] }}</strong>
                                        @if ($jogo['sets'] !== [])
                                            <button type="button" class="lp-placar" style="anchor-name: --jogo-{{ $jogo['id'] }}" popovertarget="jogo-{{ $jogo['id'] }}" aria-label="Sets de {{ $jogo['nomeA'] }} e {{ $jogo['nomeB'] }}">{{ $jogo['placar'] }}</button>
                                            <div id="jogo-{{ $jogo['id'] }}" popover class="lp-popover" style="position-anchor: --jogo-{{ $jogo['id'] }}">
                                                <div class="lp-popover-sets">
                                                    @foreach ($jogo['sets'] as $set)
                                                        <p>Set {{ $set['numero'] }} <span>{{ $set['pontosA'] }}–{{ $set['pontosB'] }}</span></p>
                                                    @endforeach
                                                </div>
                                            </div>
                                        @else
                                            <span class="lp-placar estatico">{{ $jogo['placar'] }}</span>
                                        @endif
                                        <strong>{{ $jogo['nomeB'] }}</strong>
                                    </div>
                                </div>
                            @endforeach
                        </section>
                    @endforeach
                </div>
            @endif
        @endif

        @if ($aba === 'draw')
            @unless ($draw['pronto'])
                <p class="lp-vazio">{{ $draw['mensagem'] }}</p>
            @else
                @if ($draw['previa'])
                    <p class="lp-aviso">Prévia. A chave ainda não está confirmada.</p>
                @endif
                @if ($draw['folgas'] !== [])
                    <p class="lp-nota">Folgas: {{ implode(', ', $draw['folgas']) }}.</p>
                @endif
                @if ($draw['avisoSegundo'])
                    <p class="lp-aviso">A abertura tem jogo de 2º contra 2º.</p>
                @endif

                <div class="lp-draw" style="--altura: {{ $draw['altura'] }}px">
                    @foreach ($draw['rodadas'] as $indice => $rodada)
                        <div @class(['lp-coluna', 'ultima' => $indice === count($draw['rodadas']) - 1])>
                            <h2>{{ $rodada['titulo'] }}</h2>
                            <div class="lp-miolo">
                                @foreach (array_chunk($rodada['jogos'], 2) as $par)
                                    <div class="lp-par">
                                        @foreach ($par as $jogo)
                                            <article @class(['lp-cartao', 'bye' => $jogo['bye']])>
                                                @foreach ($jogo['linhas'] as $linha)
                                                    <div @class(['lp-linha', 'venceu' => $linha['venceu'], 'folga' => $linha['folga'], 'aguarda' => $linha['aguardando']])>
                                                        <span class="origem">{{ $linha['origem'] }}</span>
                                                        <span class="nome">{{ $linha['nome'] }}</span>
                                                        <span class="sets">
                                                            @if ($linha['wo'])
                                                                WO
                                                            @elseif ($linha['sets'] !== null)
                                                                {{ $linha['sets'] }}
                                                            @endif
                                                        </span>
                                                    </div>
                                                @endforeach
                                            </article>
                                        @endforeach
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            @endunless
        @endif
    </section>
@endsection
