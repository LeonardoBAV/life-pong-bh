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
@endunless
