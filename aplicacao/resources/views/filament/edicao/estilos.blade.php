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
    .lp-atalho { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .75rem; }
    .lp-atalho a { color: var(--lp-info-texto); font-weight: 650; text-decoration: none; }
    .lp-atalho a:hover { text-decoration: underline; }
    .lp-seus-jogos { border: 1px solid var(--lp-linha); border-radius: .8rem; padding: .8rem 1rem; background: var(--lp-superficie); }
    .lp-seus-jogos h2 { margin: 0 0 .5rem; font-size: .95rem; }
    .lp-seus-jogos .lp-confronto small { color: var(--lp-texto-suave); min-width: 5.5rem; }
    .lp-grupos ul, .lp-grupos ol { list-style: none; margin: 0; padding: 0; }
    .lp-grupos li { display: flex; justify-content: space-between; gap: 1rem; padding: .45rem 0; border-bottom: 1px solid var(--lp-linha); }
    .lp-tabela-wrap { overflow-x: auto; border: 1px solid var(--lp-linha); border-radius: .8rem; background: var(--lp-superficie); }
    .lp-tabela { width: 100%; border-collapse: collapse; min-width: 36rem; }
    .lp-tabela th, .lp-tabela td { text-align: left; padding: .8rem 1rem; border-bottom: 1px solid var(--lp-linha); vertical-align: middle; }
    .lp-tabela th { font-size: .78rem; letter-spacing: .02em; text-transform: uppercase; color: var(--lp-texto-suave); background: var(--lp-superficie-2); }
    .lp-tabela tbody tr:last-child td { border-bottom: 0; }
    .lp-tabela tbody tr:hover { background: var(--lp-hover); }
    .lp-tabela a, .lp-grupos a { color: var(--lp-info-texto); font-weight: 650; text-decoration: none; }
    .lp-atleta-nome { display: flex; flex-direction: column; gap: .1rem; }
    .lp-atleta-nome small { color: var(--lp-texto-suave); font-weight: 500; }
    .lp-tabela a:hover, .lp-grupos a:hover { text-decoration: underline; }
    .lp-check { width: 2.5rem; }
    .lp-tabela th.lp-dir, .lp-tabela td.lp-dir { text-align: right; }
    .lp-selo { display: inline-flex; border-radius: 999px; padding: .15rem .55rem; font-size: .8rem; background: var(--lp-superficie-2); }
    .lp-selo.ok { background: var(--lp-destaque-fundo); color: var(--lp-destaque-texto); font-weight: 650; }
    .lp-selo.espera { background: var(--lp-info-fundo); color: var(--lp-info-texto); font-weight: 650; }
    .lp-inscricao-aberta { display: flex; flex-wrap: wrap; justify-content: space-between; gap: .75rem; align-items: center; padding: .7rem 0; border-bottom: 1px solid var(--lp-linha); }
    .lp-inscricao-aberta:last-child { border-bottom: 0; }
    .lp-inscricao-aberta a { color: var(--lp-info-texto); font-weight: 650; text-decoration: none; }
    .lp-cancelar { border: 1px solid var(--lp-magenta); background: transparent; color: var(--lp-magenta); border-radius: 999px; padding: .35rem .8rem; cursor: pointer; font: inherit; }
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
