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
                                        <span class="lp-atleta-nome">
                                            <a href="{{ $this->perfilDoAtleta($inscricao['atletaId']) }}">{{ $inscricao['nome'] }}</a>
                                            @if (filled($inscricao['apelido'] ?? null))
                                                <small>{{ $inscricao['apelido'] }}</small>
                                            @endif
                                        </span>
                                    </td>
                                    <td>
                                        <span @class(['lp-selo', 'ok' => $inscricao['confirmado'], 'espera' => $inscricao['espera'] ?? false])>{{ $inscricao['status'] }}</span>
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

            @include('filament.edicao.grupos')
        @endif

        @if ($aba === 'draw')
            @if ($painel['admin'])
                <div class="lp-acoes">{!! $this->acoesVisiveis('confirmarChave') !!}</div>
            @endif

            @include('filament.edicao.draw')
        @endif
    </div>

    @include('filament.edicao.estilos')
</x-filament-panels::page>
