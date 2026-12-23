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
