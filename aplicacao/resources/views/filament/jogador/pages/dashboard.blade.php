<x-filament-panels::page>
    <div class="lp">
        @if ($inscricoesAbertas !== [])
            <section class="lp-seus-jogos">
                <h2>Suas inscrições</h2>
                @foreach ($inscricoesAbertas as $inscricaoAberta)
                    <div class="lp-inscricao-aberta">
                        <div>
                            <strong>{{ $inscricaoAberta['titulo'] }}</strong>
                            <p class="lp-nota">{{ $inscricaoAberta['status'] }}</p>
                            <a href="{{ $inscricaoAberta['urlPublica'] }}">Ver evento</a>
                        </div>
                        <button type="button" class="lp-cancelar" wire:click="mountAction('cancelarInscricao', { edicao: {{ $inscricaoAberta['edicaoId'] }} })">Cancelar inscrição</button>
                    </div>
                @endforeach
            </section>
        @endif

        @if ($edicao === null)
            <p class="lp-vazio">Não há torneio hoje.</p>
        @else
            <div class="lp-atalho">
                <p class="lp-meta">
                    {{ $painel['status'] }}
                    · {{ $painel['modelo'] }}
                    · {{ $painel['confirmados'] }} confirmados
                    @if ($painel['local'])
                        · {{ $painel['local'] }}
                    @endif
                </p>
                <a href="{{ $urlEdicao }}">Abrir edição completa</a>
            </div>

            @if (! $temAtleta)
                <p class="lp-vazio">Seu usuário ainda não está ligado a um atleta. O admin faz esse vínculo.</p>
            @elseif ($naEspera)
                <p class="lp-vazio">Você está na lista de espera do torneio de hoje.</p>
            @elseif (! $inscrito)
                <p class="lp-vazio">Você não está inscrito no torneio de hoje.</p>
            @elseif (! $lancaSumula)
                <p class="lp-nota">As súmulas aparecem quando a fase de grupos começa.</p>
            @elseif ($jogos === [])
                <p class="lp-vazio">Você ainda não tem jogos neste torneio.</p>
            @else
                <section class="lp-seus-jogos">
                    <h2>Seus jogos</h2>
                    @foreach ($jogos as $jogo)
                        <div class="lp-jogo">
                            <div class="lp-confronto">
                                <small>{{ $jogo['fase'] }}</small>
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
                            @if ($lancaSumula && $jogo['id'] && ! $jogo['bye'] && $jogo['atletaAId'] && $jogo['atletaBId'])
                                <button type="button" @class(['lp-sumula', 'editavel' => $this->destacaBotaoSumula($jogo['atletaAId'] ?? null, $jogo['atletaBId'] ?? null)]) wire:click="mountAction('sumula', { partida: {{ $jogo['id'] }} })">Súmula</button>
                            @endif
                        </div>
                    @endforeach
                </section>
            @endif
        @endif
    </div>

    @include('filament.edicao.estilos')
</x-filament-panels::page>
