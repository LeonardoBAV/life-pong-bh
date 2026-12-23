@if ($inscricoes === [])
    @if ($vazio)
        <p class="lp-vazio">{{ $vazio }}</p>
    @endif
@else
    <h2 class="lp-subtitulo">{{ $titulo }}</h2>
    <div class="lp-tabela-wrap">
        <table class="lp-tabela">
            <thead>
                <tr>
                    <th>Inscrito às</th>
                    <th>Atleta</th>
                    <th>Presença</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($inscricoes as $inscricao)
                    <tr>
                        <td data-rotulo="Inscrito às">{{ $inscricao['inscritoEm'] ?: '—' }}</td>
                        <td data-rotulo="Atleta">
                            <span class="lp-atleta-nome">
                                <a href="{{ route('atletas.show', $inscricao['atletaId']) }}">{{ $inscricao['nome'] }}</a>
                                @if (filled($inscricao['apelido'] ?? null))
                                    <small>{{ $inscricao['apelido'] }}</small>
                                @endif
                            </span>
                        </td>
                        <td data-rotulo="Presença">
                            <span @class(['lp-selo', 'ok' => $inscricao['confirmado'], 'espera' => $inscricao['espera']])>{{ $inscricao['status'] }}</span>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
