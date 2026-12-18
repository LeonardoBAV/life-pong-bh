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
                <div class="lp-acoes">{!! $this->acoesVisiveis('cadastrarAtleta', 'inscrever', 'teto', 'modelo') !!}</div>
            @endif

            @if ($painel['grade'])
                <p class="lp-nota">Com {{ $painel['confirmados'] }} confirmados, este modelo produz {{ $painel['grade'] }}.</p>
            @endif

            @if ($painel['observacao'])
                <p class="lp-nota">{{ $painel['observacao'] }}</p>
            @endif

            @if ($painel['podeDesfazerSorteio'])
                <p class="lp-aviso">O sorteio já foi feito. Inscrever outro confirmado desfaz os grupos.</p>
            @endif

            @if ($painel['inscricoes'] === [])
                <p class="lp-vazio">Ninguém inscrito ainda.</p>
            @else
                @if ($painel['alteraInscricoes'] && $inscricoesSelecionadas !== [])
                    <div class="lp-lote">
                        <span>{{ count($inscricoesSelecionadas) }} selecionados</span>
                        {!! $this->acoesVisiveis('removerSelecionadas') !!}
                    </div>
                @endif

                <div class="lp-tabela-wrap">
                    <table class="lp-tabela">
                        <thead>
                            <tr>
                                @if ($painel['alteraInscricoes'])
                                    <th class="lp-check">
                                        <input type="checkbox" wire:click="alternarTodasInscricoes" @checked(count($inscricoesSelecionadas) === count($painel['inscricoes'])) aria-label="Selecionar todas as inscrições">
                                    </th>
                                @endif
                                <th>Inscrito às</th>
                                <th>Atleta</th>
                                <th>Presença</th>
                                @if ($painel['alteraInscricoes'])
                                    <th class="lp-dir">Ações</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($painel['inscricoes'] as $inscricao)
                                <tr>
                                    @if ($painel['alteraInscricoes'])
                                        <td class="lp-check">
                                            <input type="checkbox" value="{{ $inscricao['id'] }}" wire:model.live="inscricoesSelecionadas" aria-label="Selecionar {{ $inscricao['nome'] }}">
                                        </td>
                                    @endif
                                    <td>{{ $inscricao['inscritoEm'] ?: '—' }}</td>
                                    <td>
                                        <a href="{{ $this->perfilDoAtleta($inscricao['atletaId']) }}">{{ $inscricao['nome'] }}</a>
                                    </td>
                                    <td>
                                        <span @class(['lp-selo', 'ok' => $inscricao['confirmado']])>{{ $inscricao['status'] }}</span>
                                    </td>
                                    @if ($painel['alteraInscricoes'])
                                        <td class="lp-dir">
                                            <div class="lp-linha-acoes">
                                                <button type="button" wire:click="mountAction('presenca', { inscricao: {{ $inscricao['id'] }} })">Presença</button>
                                                <button type="button" class="perigo" wire:click="mountAction('removerInscricao', { inscricao: {{ $inscricao['id'] }} })">Remover</button>
                                            </div>
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        @endif

        @if ($aba === 'grupos')
            @if ($painel['admin'])
                <div class="lp-acoes">{!! $this->acoesVisiveis('sortear', 'desfazerSorteio', 'confirmarGrupos', 'iniciarGrupos', 'trocar', 'gerarPdf') !!}</div>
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
                                        <a href="{{ $this->perfilDoAtleta($atleta['atletaId']) }}">{{ $atleta['nome'] }}</a>
                                        @if ($atleta['pote'])
                                            <small>pote {{ $atleta['pote'] }}@if ($atleta['ranking']) · ranking {{ $atleta['ranking'] }}@endif</small>
                                        @else
                                            <small>sem ranking</small>
                                        @endif
                                        @if ($atleta['desempate'])
                                            <small>sorteio {{ $atleta['desempate'] }}</small>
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
                                    @if ($lancaSumula)
                                        <button type="button" @class(['lp-sumula', 'editavel' => $this->destacaBotaoSumula($jogo['atletaAId'] ?? null, $jogo['atletaBId'] ?? null)]) wire:click="mountAction('sumula', { partida: {{ $jogo['id'] }} })">Súmula</button>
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
                                                    <button type="button" @class(['lp-sumula', 'editavel' => $this->destacaBotaoSumula($jogo['atletaAId'] ?? null, $jogo['atletaBId'] ?? null)]) wire:click="mountAction('sumula', { partida: {{ $jogo['id'] }} })">Súmula</button>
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
        .lp { display: grid; gap: 1rem; color: var(--lp-texto); }
        .lp-abas { display: flex; gap: .5rem; }
        .lp-abas button, .lp-jogo button, .lp-cartao > button {
            border: 1px solid var(--lp-linha);
            background: transparent;
            color: inherit;
            border-radius: 999px;
            padding: .35rem .8rem;
            cursor: pointer;
            font: inherit;
        }
        .lp-abas button.ativa { background: var(--lp-destaque-fundo); border-color: var(--lp-verde); color: var(--lp-destaque-texto); }
        .lp-jogo button.lp-sumula.editavel, .lp-cartao > button.lp-sumula.editavel {
            background: var(--lp-destaque-fundo);
            border-color: var(--lp-verde);
            color: var(--lp-destaque-texto);
            font-weight: 650;
        }
        .lp-meta, .lp-nota { margin: 0; color: var(--lp-texto-suave); }
        .lp-aviso { margin: 0; padding: .6rem .8rem; border-radius: .6rem; background: var(--lp-alerta-fundo); color: var(--lp-alerta-texto); }
        .lp-vazio { margin: 0; }
        .lp-acoes { display: flex; flex-wrap: wrap; gap: .5rem; }
        .lp-grupos ul, .lp-grupos ol { list-style: none; margin: 0; padding: 0; }
        .lp-grupos li { display: flex; justify-content: space-between; gap: 1rem; padding: .45rem 0; border-bottom: 1px solid var(--lp-linha); }
        .lp-tabela-wrap { overflow-x: auto; border: 1px solid var(--lp-linha); border-radius: .8rem; background: var(--lp-superficie); }
        .lp-tabela { width: 100%; border-collapse: collapse; min-width: 36rem; }
        .lp-tabela th, .lp-tabela td { text-align: left; padding: .8rem 1rem; border-bottom: 1px solid var(--lp-linha); vertical-align: middle; }
        .lp-tabela th { font-size: .78rem; letter-spacing: .02em; text-transform: uppercase; color: var(--lp-texto-suave); background: var(--lp-superficie-2); }
        .lp-tabela tbody tr:last-child td { border-bottom: 0; }
        .lp-tabela tbody tr:hover { background: var(--lp-hover); }
        .lp-tabela a, .lp-grupos a { color: var(--lp-info-texto); font-weight: 650; text-decoration: none; }
        .lp-tabela a:hover, .lp-grupos a:hover { text-decoration: underline; }
        .lp-check { width: 2.5rem; }
        .lp-tabela th.lp-dir, .lp-tabela td.lp-dir { text-align: right; }
        .lp-selo { display: inline-flex; border-radius: 999px; padding: .15rem .55rem; font-size: .8rem; background: var(--lp-superficie-2); }
        .lp-selo.ok { background: var(--lp-destaque-fundo); color: var(--lp-destaque-texto); font-weight: 650; }
        .lp-linha-acoes { display: flex; justify-content: flex-end; gap: .4rem; }
        .lp-linha-acoes button, .lp-lote button { border: 1px solid var(--lp-linha); background: transparent; color: inherit; border-radius: .5rem; padding: .3rem .65rem; cursor: pointer; font: inherit; }
        .lp-linha-acoes button.perigo { color: var(--lp-magenta); border-color: var(--lp-magenta); }
        .lp-lote { display: flex; align-items: center; justify-content: space-between; gap: .75rem; padding: .65rem .8rem; border-radius: .7rem; background: var(--lp-info-fundo); }
        .lp-grupos { display: grid; grid-template-columns: repeat(auto-fit, minmax(16rem, 1fr)); gap: 1rem; }
        .lp-grupos section { border: 1px solid var(--lp-linha); border-radius: .8rem; padding: .8rem 1rem; background: var(--lp-superficie); }
        .lp-grupos h3, .lp-coluna h3 { margin: 0 0 .5rem; font-size: .95rem; }
        .lp-grupos small { display: block; color: var(--lp-texto-suave); }
        .lp-jogo { display: flex; justify-content: space-between; gap: .5rem; align-items: center; padding: .45rem 0; }
        .lp-confronto { display: flex; align-items: center; gap: .45rem; flex-wrap: wrap; }
        .lp-placar { border: 0; border-radius: 999px; padding: .15rem .55rem; font: inherit; font-weight: 650; background: var(--lp-info-fundo); color: var(--lp-info-texto); cursor: pointer; }
        .lp-placar.estatico { background: transparent; color: var(--lp-texto-suave); font-weight: 500; cursor: default; }
        .lp-popover { margin: 0; inset: auto; position-area: bottom; position-try-fallbacks: flip-block; width: max-content; border: 1px solid var(--lp-linha); border-radius: .7rem; padding: .7rem .9rem; background: var(--lp-superficie); color: inherit; font: inherit; box-shadow: 0 12px 32px rgb(0 0 0 / .16); }
        .lp-popover-sets { display: grid; grid-template-columns: repeat(2, max-content); gap: .35rem 1.2rem; }
        .lp-popover p { display: flex; justify-content: space-between; gap: .8rem; margin: 0; }
        .lp-draw { display: flex; gap: 2.2rem; overflow-x: auto; padding: .5rem .25rem 1.5rem; }
        .lp-coluna { min-width: 15.5rem; display: flex; flex-direction: column; }
        .lp-miolo { min-height: var(--altura); display: flex; flex-direction: column; justify-content: space-around; flex: 1; }
        .lp-par { position: relative; display: flex; flex-direction: column; justify-content: space-around; flex: 1; gap: .6rem; padding-right: 1.4rem; }
        .lp-coluna:not(.ultima) .lp-par::before { content: ""; position: absolute; right: 0; top: 22%; bottom: 22%; border-right: 2px solid var(--lp-linha); }
        .lp-coluna:not(.ultima) .lp-par::after { content: ""; position: absolute; right: -1.4rem; top: 50%; width: 1.4rem; border-top: 2px solid var(--lp-linha); }
        .lp-cartao { position: relative; border: 1px solid var(--lp-linha); border-radius: .7rem; overflow: hidden; background: var(--lp-superficie); }
        .lp-coluna:not(.ultima) .lp-cartao::after { content: ""; position: absolute; right: -1.15rem; top: 50%; width: 1.15rem; border-top: 2px solid var(--lp-linha); }
        .lp-linha { display: grid; grid-template-columns: 2.2rem 1fr auto; gap: .4rem; align-items: center; min-height: 2.1rem; padding: .25rem .55rem; }
        .lp-linha + .lp-linha { border-top: 1px solid var(--lp-linha); }
        .lp-linha.venceu { background: var(--lp-destaque-fundo); font-weight: 650; }
        .lp-linha.folga, .lp-linha.aguarda { color: var(--lp-texto-suave); font-style: italic; }
        .origem { font-size: .75rem; color: var(--lp-info-texto); }
        .nome { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .sets { min-width: 1.4rem; text-align: right; }
        .lp-cartao > button { margin: .35rem .55rem .5rem; }
    </style>
</x-filament-panels::page>
