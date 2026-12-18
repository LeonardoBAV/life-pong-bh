<x-filament-panels::page>
    <div class="lp">
        <div class="lp-abas">
            <button type="button" wire:click="selecionarAba('inscricoes')" @class(['ativa' => $aba === 'inscricoes'])>Inscrições</button>
            <button type="button" wire:click="selecionarAba('grupos')" @class(['ativa' => $aba === 'grupos'])>Grupos</button>
            <button type="button" wire:click="selecionarAba('draw')" @class(['ativa' => $aba === 'draw'])>Draw</button>
        </div>

        <p class="lp-meta">
            {{ $painel['modelo'] }}
            · teto {{ $painel['max'] }}
            · {{ $painel['confirmados'] }} confirmados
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

        @if ($aba === 'inscricoes')
            @if ($painel['admin'])
                <div class="lp-acoes">{!! $this->acoesVisiveis('inscrever', 'teto', 'modelo', 'sortear') !!}</div>
            @endif

            @if ($painel['grade'])
                <p class="lp-nota">Com {{ $painel['confirmados'] }} confirmados, este modelo produz {{ $painel['grade'] }}.</p>
            @endif

            @if ($painel['observacao'])
                <p class="lp-nota">{{ $painel['observacao'] }}</p>
            @endif

            @if ($painel['inscricoes'] === [])
                <p class="lp-vazio">Ninguém inscrito ainda.</p>
            @else
                <ul class="lp-lista">
                    @foreach ($painel['inscricoes'] as $inscricao)
                        <li>
                            <span>{{ $inscricao['nome'] }}</span>
                            <span @class(['ok' => $inscricao['confirmado']])>{{ $inscricao['status'] }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        @endif

        @if ($aba === 'grupos')
            @if ($painel['admin'])
                <div class="lp-acoes">{!! $this->acoesVisiveis('sortear', 'confirmarGrupos', 'iniciarGrupos', 'trocar') !!}</div>
            @endif

            @if ($painel['grupos'] === [])
                <p class="lp-vazio">Os grupos aparecem depois do sorteio.</p>
            @else
                <div class="lp-grupos">
                    @foreach ($painel['grupos'] as $grupo)
                        <section>
                            <h3>Grupo {{ $grupo['letra'] }}</h3>
                            <ul>
                                @foreach ($grupo['atletas'] as $atleta)
                                    <li>
                                        {{ $atleta['nome'] }}
                                        @if ($atleta['pote'])
                                            <small>pote {{ $atleta['pote'] }}@if ($atleta['ranking']) · ranking {{ $atleta['ranking'] }}@endif</small>
                                        @else
                                            <small>sem ranking</small>
                                        @endif
                                        @if ($atleta['desempate'])
                                            <small>sorteio {{ $atleta['desempate'] }}</small>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>

                            @if ($grupo['temResultado'])
                                <ol>
                                    @foreach ($grupo['classificacao'] as $linha)
                                        <li @class(['classifica' => $linha['classifica']])>
                                            {{ $linha['nome'] }}
                                            @unless ($linha['classifica'])
                                                <small>fica na fase de grupos</small>
                                            @endunless
                                        </li>
                                    @endforeach
                                </ol>
                            @endif

                            @foreach ($grupo['jogos'] as $jogo)
                                <div class="lp-jogo">
                                    <div>
                                        <strong>{{ $jogo['nomeA'] }}</strong>
                                        <span>{{ $jogo['resumo'] }}</span>
                                        <strong>{{ $jogo['nomeB'] }}</strong>
                                    </div>
                                    @if ($lancaSumula)
                                        <button type="button" wire:click="mountAction('sumula', { partida: {{ $jogo['id'] }} })">Súmula</button>
                                    @endif
                                </div>
                            @endforeach
                        </section>
                    @endforeach
                </div>
            @endif
        @endif

        @if ($aba === 'draw')
            @if ($painel['admin'])
                <div class="lp-acoes">{!! $this->acoesVisiveis('confirmarChave') !!}</div>
            @endif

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
                            <h3>{{ $rodada['titulo'] }}</h3>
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
                                                @if ($jogo['id'] && ! $jogo['bye'] && $lancaSumula)
                                                    <button type="button" wire:click="mountAction('sumula', { partida: {{ $jogo['id'] }} })">Súmula</button>
                                                @endif
                                            </article>
                                        @endforeach
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        @endif
    </div>

    <style>
        .lp { display: grid; gap: 1rem; }
        .lp-abas { display: flex; gap: .5rem; }
        .lp-abas button, .lp-jogo button, .lp-cartao > button {
            border: 1px solid light-dark(#d6d3d1, #57534e);
            background: transparent;
            color: inherit;
            border-radius: 999px;
            padding: .35rem .8rem;
            cursor: pointer;
            font: inherit;
        }
        .lp-abas button.ativa { background: light-dark(#ffedd5, #431407); border-color: #f97316; }
        .lp-meta, .lp-nota { margin: 0; color: light-dark(#57534e, #d6d3d1); }
        .lp-aviso { margin: 0; padding: .6rem .8rem; border-radius: .6rem; background: light-dark(#ffedd5, #431407); }
        .lp-vazio { margin: 0; }
        .lp-acoes { display: flex; flex-wrap: wrap; gap: .5rem; }
        .lp-lista, .lp-grupos ul, .lp-grupos ol { list-style: none; margin: 0; padding: 0; }
        .lp-lista li, .lp-grupos li { display: flex; justify-content: space-between; gap: 1rem; padding: .45rem 0; border-bottom: 1px solid light-dark(#e7e5e4, #44403c); }
        .lp-lista .ok { color: #c2410c; font-weight: 650; }
        .lp-grupos { display: grid; grid-template-columns: repeat(auto-fit, minmax(16rem, 1fr)); gap: 1rem; }
        .lp-grupos section { border: 1px solid light-dark(#e7e5e4, #44403c); border-radius: .8rem; padding: .8rem 1rem; }
        .lp-grupos h3, .lp-coluna h3 { margin: 0 0 .5rem; font-size: .95rem; }
        .lp-grupos small { display: block; color: light-dark(#78716c, #a8a29e); }
        .lp-grupos .classifica { font-weight: 650; }
        .lp-jogo { display: flex; justify-content: space-between; gap: .5rem; align-items: center; padding: .45rem 0; }
        .lp-jogo span { margin: 0 .35rem; color: light-dark(#78716c, #a8a29e); }
        .lp-draw { display: flex; gap: 2.2rem; overflow-x: auto; padding: .5rem .25rem 1.5rem; }
        .lp-coluna { min-width: 15.5rem; display: flex; flex-direction: column; }
        .lp-miolo { min-height: var(--altura); display: flex; flex-direction: column; justify-content: space-around; flex: 1; }
        .lp-par { position: relative; display: flex; flex-direction: column; justify-content: space-around; flex: 1; gap: .6rem; padding-right: 1.4rem; }
        .lp-coluna:not(.ultima) .lp-par::before { content: ""; position: absolute; right: 0; top: 22%; bottom: 22%; border-right: 2px solid light-dark(#d6d3d1, #57534e); }
        .lp-coluna:not(.ultima) .lp-par::after { content: ""; position: absolute; right: -1.4rem; top: 50%; width: 1.4rem; border-top: 2px solid light-dark(#d6d3d1, #57534e); }
        .lp-cartao { position: relative; border: 1px solid light-dark(#e7e5e4, #44403c); border-radius: .7rem; overflow: hidden; background: light-dark(#fff, #1c1917); }
        .lp-coluna:not(.ultima) .lp-cartao::after { content: ""; position: absolute; right: -1.15rem; top: 50%; width: 1.15rem; border-top: 2px solid light-dark(#d6d3d1, #57534e); }
        .lp-linha { display: grid; grid-template-columns: 2.2rem 1fr auto; gap: .4rem; align-items: center; min-height: 2.1rem; padding: .25rem .55rem; }
        .lp-linha + .lp-linha { border-top: 1px solid light-dark(#e7e5e4, #44403c); }
        .lp-linha.venceu { background: light-dark(#ffedd5, #431407); font-weight: 650; }
        .lp-linha.folga, .lp-linha.aguarda { color: light-dark(#a8a29e, #78716c); font-style: italic; }
        .origem { font-size: .75rem; color: light-dark(#c2410c, #fdba74); }
        .nome { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .sets { min-width: 1.4rem; text-align: right; }
        .lp-cartao > button { margin: .35rem .55rem .5rem; }
    </style>
</x-filament-panels::page>
