<x-filament-panels::page>
    <div class="lp-ranking">
        <p class="lp-nota">Valem as {{ $rachao->ranking_melhores }} maiores pontuações dos últimos {{ $rachao->ranking_validade_meses }} meses. No dia em que uma edição completa o prazo, ela sai da soma e continua no histórico.</p>
        <p class="lp-dica">Clique no atleta para ver de quais edições veio cada pontuação. Só as {{ $rachao->ranking_melhores }} maiores entram na soma.</p>

        @if ($linhas === [])
            <p class="lp-vazio">Ninguém tem ponto válido hoje.</p>
        @else
            <div class="lp-ranking-quadro">
                <div class="lp-ranking-cabeca" aria-hidden="true">
                    <span>Posição</span>
                    <span>Atleta</span>
                    <span>Pontos</span>
                    <span></span>
                </div>

                @foreach ($linhas as $indice => $linha)
                    @php
                        $posicao = $indice + 1;
                        $podio = match ($posicao) {
                            1 => 'ouro',
                            2 => 'prata',
                            3 => 'bronze',
                            default => null,
                        };
                        $expiradas = $linha->expiradas;
                        usort($expiradas, function ($a, $b): int {
                            if ($a->data !== $b->data) {
                                return $b->data <=> $a->data;
                            }

                            return $b->edicaoId <=> $a->edicaoId;
                        });
                        $edicoes = [];
                        foreach ($linha->entraram as $pontuacao) {
                            $edicoes[] = ['pontuacao' => $pontuacao, 'situacao' => 'soma'];
                        }
                        foreach ($linha->deFora as $pontuacao) {
                            $edicoes[] = ['pontuacao' => $pontuacao, 'situacao' => 'fora'];
                        }
                        foreach ($expiradas as $pontuacao) {
                            $edicoes[] = ['pontuacao' => $pontuacao, 'situacao' => 'expirada'];
                        }
                    @endphp

                    <details @class(['lp-ranking-item', $podio])>
                        <summary>
                            <span class="lp-posicao" aria-label="{{ $posicao }}º lugar">
                                @if ($podio)
                                    <svg class="lp-medalha" viewBox="0 0 32 32" aria-hidden="true">
                                        <defs>
                                            <linearGradient id="lp-fita-{{ $podio }}" x1="0" y1="0" x2="0" y2="1">
                                                <stop offset="0" stop-color="currentColor" stop-opacity=".35"/>
                                                <stop offset="1" stop-color="currentColor" stop-opacity=".8"/>
                                            </linearGradient>
                                            <radialGradient id="lp-disco-{{ $podio }}" cx="35%" cy="30%" r="70%">
                                                <stop offset="0" stop-color="#fff" stop-opacity=".7"/>
                                                <stop offset=".35" stop-color="currentColor"/>
                                                <stop offset="1" stop-color="currentColor"/>
                                            </radialGradient>
                                        </defs>
                                        <path d="M9.2 1.6h5.2l1.2 8.4-4.2 2.1-2.2-10.5Zm8.2 0h5.2l-2.2 10.5-4.2-2.1 1.2-8.4Z" fill="url(#lp-fita-{{ $podio }})"/>
                                        <circle cx="16" cy="20.2" r="9.4" fill="url(#lp-disco-{{ $podio }})"/>
                                        <circle cx="16" cy="20.2" r="6.6" fill="none" stroke="rgb(255 255 255 / .7)" stroke-width="1.3"/>
                                        <text x="16" y="23.3" text-anchor="middle" font-size="8.2" font-weight="800" fill="#fff">{{ $posicao }}</text>
                                    </svg>
                                @else
                                    <span class="lp-numero">{{ $posicao }}</span>
                                @endif
                            </span>
                            <span class="lp-atleta">
                                <strong>{{ $linha->nome }}</strong>
                                <small>{{ count($linha->entraram) }} {{ count($linha->entraram) === 1 ? 'resultado na soma' : 'resultados na soma' }}</small>
                            </span>
                            <span class="lp-pontos">
                                <strong>{{ $linha->total }}</strong>
                                <small>pts</small>
                            </span>
                            <span class="lp-seta" aria-hidden="true"></span>
                        </summary>

                        <div class="lp-ranking-detalhe">
                            <p class="lp-detalhe-titulo">Edições de {{ $linha->nome }}</p>
                            <ul>
                                @foreach ($edicoes as $item)
                                    @php
                                        $pontuacao = $item['pontuacao'];
                                        $situacao = $item['situacao'];
                                        $rotulo = match ($situacao) {
                                            'soma' => 'Na soma',
                                            'fora' => 'Fora das '.$rachao->ranking_melhores,
                                            default => 'Expirada',
                                        };
                                    @endphp
                                    <li @class(['lp-edicao', $situacao])>
                                        <span class="lp-selo">{{ $rotulo }}</span>
                                        <span class="lp-edicao-info">
                                            <strong>Edição {{ $pontuacao->edicaoNumero }}</strong>
                                            <small>
                                                {{ \Illuminate\Support\Carbon::parse($pontuacao->data)->format('d/m/Y') }}
                                                @if ($pontuacao->categoria)
                                                    · {{ $pontuacao->categoria }}
                                                @endif
                                                @if ($pontuacao->colocacao)
                                                    · {{ $pontuacao->colocacao }}
                                                @endif
                                            </small>
                                        </span>
                                        <span class="lp-edicao-pontos">{{ $pontuacao->pontos }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </details>
                @endforeach
            </div>
        @endif
    </div>

    <style>
        .lp-ranking { display: grid; gap: .85rem; }
        .lp-nota, .lp-dica { margin: 0; color: light-dark(#57534e, #d6d3d1); }
        .lp-dica { font-size: .92rem; }
        .lp-vazio { margin: 0; }
        .lp-ranking-quadro {
            overflow: hidden;
            border: 1px solid light-dark(#e7e5e4, #44403c);
            border-radius: 1rem;
            background: light-dark(#fff, #1c1917);
            box-shadow: 0 18px 40px rgb(28 25 23 / .06);
        }
        .lp-ranking-cabeca, .lp-ranking-item summary {
            display: grid;
            grid-template-columns: 4.4rem minmax(0, 1fr) 5.6rem 1.4rem;
            gap: .75rem;
            align-items: center;
        }
        .lp-ranking-cabeca {
            padding: .85rem 1.1rem;
            font-size: .74rem;
            letter-spacing: .08em;
            text-transform: uppercase;
            color: light-dark(#78716c, #a8a29e);
            background: light-dark(#fafaf9, #292524);
            border-bottom: 1px solid light-dark(#e7e5e4, #44403c);
        }
        .lp-ranking-cabeca span:nth-child(3) { text-align: right; }
        .lp-ranking-item { border-bottom: 1px solid light-dark(#e7e5e4, #44403c); }
        .lp-ranking-item:last-child { border-bottom: 0; }
        .lp-ranking-item summary {
            padding: .95rem 1.1rem;
            cursor: pointer;
            list-style: none;
        }
        .lp-ranking-item summary::-webkit-details-marker { display: none; }
        .lp-ranking-item summary:hover { background: light-dark(#fff7ed, #292524); }
        .lp-ranking-item.ouro { background: linear-gradient(90deg, light-dark(#fffbeb, #422006), light-dark(#fff, #1c1917) 42%); }
        .lp-ranking-item.prata { background: linear-gradient(90deg, light-dark(#f8fafc, #1e293b), light-dark(#fff, #1c1917) 42%); }
        .lp-ranking-item.bronze { background: linear-gradient(90deg, light-dark(#fff7ed, #431407), light-dark(#fff, #1c1917) 42%); }
        .lp-ranking-item.ouro summary:hover { background: light-dark(#fef3c7, #451a03); }
        .lp-ranking-item.prata summary:hover { background: light-dark(#e2e8f0, #334155); }
        .lp-ranking-item.bronze summary:hover { background: light-dark(#ffedd5, #7c2d12); }
        .lp-posicao { display: flex; justify-content: center; }
        .lp-medalha { width: 2.35rem; height: 2.35rem; filter: drop-shadow(0 4px 8px rgb(0 0 0 / .16)); }
        .lp-ranking-item.ouro .lp-medalha { color: #d97706; }
        .lp-ranking-item.prata .lp-medalha { color: #64748b; }
        .lp-ranking-item.bronze .lp-medalha { color: #c2410c; }
        .lp-numero {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 2.1rem;
            height: 2.1rem;
            border-radius: 999px;
            font-weight: 700;
            background: light-dark(#f5f5f4, #44403c);
            color: light-dark(#44403c, #e7e5e4);
        }
        .lp-atleta { display: grid; gap: .12rem; min-width: 0; }
        .lp-atleta strong { font-size: 1.02rem; }
        .lp-atleta small, .lp-pontos small, .lp-edicao-info small { color: light-dark(#78716c, #a8a29e); }
        .lp-pontos { display: grid; justify-items: end; line-height: 1; }
        .lp-pontos strong { font-size: 1.35rem; font-variant-numeric: tabular-nums; }
        .lp-ranking-item.ouro .lp-pontos strong { color: #b45309; }
        .lp-ranking-item.prata .lp-pontos strong { color: light-dark(#334155, #cbd5e1); }
        .lp-ranking-item.bronze .lp-pontos strong { color: #c2410c; }
        .lp-seta {
            width: .55rem;
            height: .55rem;
            border-right: 2px solid currentColor;
            border-bottom: 2px solid currentColor;
            transform: rotate(45deg);
            justify-self: end;
            opacity: .55;
            transition: transform .18s ease;
        }
        .lp-ranking-item[open] .lp-seta { transform: rotate(225deg); }
        .lp-ranking-detalhe {
            padding: 0 1.1rem 1.05rem 5.15rem;
        }
        .lp-detalhe-titulo {
            margin: 0 0 .65rem;
            font-size: .82rem;
            letter-spacing: .04em;
            text-transform: uppercase;
            color: light-dark(#78716c, #a8a29e);
        }
        .lp-ranking-detalhe ul { list-style: none; margin: 0; padding: 0; display: grid; gap: .45rem; }
        .lp-edicao {
            display: grid;
            grid-template-columns: 7.4rem minmax(0, 1fr) auto;
            gap: .7rem;
            align-items: center;
            padding: .7rem .8rem;
            border-radius: .75rem;
            border: 1px solid light-dark(#e7e5e4, #44403c);
            background: light-dark(#fafaf9, #292524);
        }
        .lp-edicao.soma {
            border-color: light-dark(#fdba74, #9a3412);
            background: light-dark(#fff7ed, #431407);
            box-shadow: inset 3px 0 0 #f97316;
        }
        .lp-edicao.fora, .lp-edicao.expirada { opacity: .72; }
        .lp-selo {
            display: inline-flex;
            justify-content: center;
            border-radius: 999px;
            padding: .18rem .5rem;
            font-size: .75rem;
            font-weight: 700;
            background: light-dark(#e7e5e4, #44403c);
        }
        .lp-edicao.soma .lp-selo {
            background: light-dark(#ffedd5, #9a3412);
            color: light-dark(#9a3412, #ffedd5);
        }
        .lp-edicao-info { display: grid; gap: .1rem; min-width: 0; }
        .lp-edicao-pontos { font-weight: 750; font-variant-numeric: tabular-nums; }
        .lp-edicao.soma .lp-edicao-pontos { color: light-dark(#9a3412, #fdba74); }
        @media (max-width: 720px) {
            .lp-ranking-cabeca { display: none; }
            .lp-ranking-item summary { grid-template-columns: 3.4rem minmax(0, 1fr) auto 1rem; padding: .85rem .8rem; }
            .lp-ranking-detalhe { padding: 0 .8rem .9rem; }
            .lp-edicao { grid-template-columns: 1fr auto; }
            .lp-selo { grid-column: 1 / -1; justify-self: start; }
        }
    </style>
</x-filament-panels::page>
