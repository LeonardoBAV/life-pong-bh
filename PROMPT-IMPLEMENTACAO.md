# Prompt de implementação — Rachão da Life Pong BH

Cole o bloco abaixo como primeira mensagem de uma sessão nova de código.

---

Implemente a versão 1 do Rachão da Life Pong BH.

A fonte da verdade é o arquivo `SPEC.md` nesta pasta (`/home/leo/Projects/life-pong-bh/SPEC.md`), versão 1.1. Leia a spec inteira antes de criar arquivo. Se uma regra da spec e uma suposição sua divergirem, vale a spec. Não invente módulo que a seção 15 deixa de fora. Não responda as perguntas da seção 17 com feature nova: inscrição é do admin, não há jogo de 3º, não há rateio, não há agenda de mesas.

## Stack

- Laravel e Filament PHP nas versões estáveis no momento em que o projeto for criado.
- PHP compatível com essas versões.
- Banco relacional do Laravel (SQLite no ambiente local serve para desenvolver e testar).
- Interface em português (pt_BR).
- Fuso `America/Sao_Paulo`. Sexta-feira da edição é nesse fuso.
- Dois painéis Filament:
  - **Admin** (`admin`): só usuário com `admin = true`. Edições, atletas, usuários, inscrições, sorteio, confirmação da chave, correção de súmula, tabelas das categorias e configuração do ranking.
  - **Jogador** (`jogador`): usuário logado. Abas Inscrições, Grupos e Draw da edição, súmula apenas dos jogos em que ele é um dos dois atletas, ranking e o próprio histórico.
- O admin cria usuário com e-mail e senha inicial. Login é o do Filament.
- Crie a aplicação em `/home/leo/Projects/life-pong-bh/aplicacao`. Não apague `SPEC.md` nem este prompt.

## O que construir

Um rachão fixo, Life Pong BH, com várias edições de sexta. Cada edição tem teto de jogadores (`max_jogadores` ≥ 4), um modelo de grupos e, ao fechar as inscrições, uma categoria.

Mínimo para a edição acontecer: 4 confirmados. Com menos, não fecha inscrição e não sorteia grupo.

Modelos de grupo, um por edição:

- `trios_e_duplas` — enche trios; sobra 2 vira uma dupla; sobra 1 vira duas duplas.
- `duplas_e_trio` — enche duplas; um trio só quando o total é ímpar.
- `sobra_em_quarteto` — começa em trios; sobra 1 vira um quarteto; sobra 2, a partir de 8 pessoas, vira dois quartetos; com 5, um quarteto e uma dupla.

Grupo de 1 não existe. Grupo de 5 não existe. Grupo de 4 só no terceiro modelo, no máximo dois por edição.

Sorteio por potes do ranking (seção 7), não sorteio puro:

- Pote 1: um cabeça de chave por grupo, os melhores do ranking.
- Potes seguintes: um por grupo que ainda tem vaga. Pote 3 só em grupo com terceira vaga. Pote 4 só no quarteto.
- Dentro do pote, o acaso escolhe o grupo. Nenhum grupo recebe dois do mesmo pote.
- Quem não tem pontuação válida vai para o fim, sorteado entre os sem pontuação.
- Um grupo só não usa pote.
- Guarde `pote` e `posicao_ranking` em cada atleta do grupo.
- O admin pode trocar atletas entre grupos até o primeiro placar, mantendo o tamanho. A tela mostra o pote.

Jogo: melhor de 5 sets, set a 11 com diferença de 2. Recuse placar inválido (11–10, 12–11, set depois da partida já ter acabado). WO conta vitória e fica fora do saldo de sets e pontos. Reencontro no mata-mata é jogo novo.

Classificação do grupo: vitórias, confronto direto quando dois empatam, razão de sets e de pontos entre os empatados, depois no grupo inteiro, depois sorteio registrado. Passam o 1º e o 2º. Dupla classifica os dois. Trio elimina o 3º. Quarteto elimina o 3º e o 4º.

Mata-mata, uma forma só (seção 9): chave de 2, 4, 8 ou 16, folga (bye) até completar. Folga primeiro para os 1ºs de melhor campanha (razão de sets, depois pontos, depois sorteio). 2º de dupla entra nessa conta com o único jogo, razão no máximo 2÷3. Cruzamento: 4 grupos A×C e B×D; 2 grupos A×B; 3 grupos com duas folgas como no exemplo da spec. Mesmo grupo não se enfrenta na primeira rodada. 2º×2º só quando a folga tornar inevitável, e a prévia avisa.

Draw: diagrama horizontal no estilo WTT (seção 14). Colunas da esquerda para a direita, cartão com duas linhas, nome, origem `(A1)`, sets vencidos à direita, linha até o cartão seguinte. Folga escrita no lugar do adversário, sem número, atleta já na coluna da frente. O cartão abre a súmula. Role para o lado se não couber. Não substitua o Draw por uma tabela.

Súmula: qualquer um dos dois atletas, logado, lança. Um basta. Se os dois editarem, vale o último, com quem lançou e quando. Admin lança e corrige qualquer jogo. Edição encerrada: só admin altera.

Ranking (seção 18): cada edição encerrada gera uma pontuação por atleta, datada na sexta da edição. Validade padrão 4 meses, configurável. Entram no total as maiores válidas, padrão 8, configurável. Quem tem menos soma todas. Categoria pelo número de confirmados ao fechar:

- 4–7 Contender
- 8–11 Star Contender
- 12–15 Champions
- 16+ Smash

Pontos padrão da spec (campeão 50/100/150/200 e a escada até a fase de grupos). Admin pode editar a tabela; edição já encerrada não é regravada. Mudar validade ou “quantas melhores” recalcula o total na hora.

## Ordem sugerida

1. Projeto Laravel + Filament, dois painéis, usuário admin inicial, idioma e fuso.
2. Models, migrations e enums da seção 12.
3. Serviços puros, com teste automatizado, antes da tela: validação de set, formação dos três modelos de grupo, sorteio por potes, classificação de grupo, chave com folga e cruzamento, categoria e ranking (janela de meses e N melhores).
4. Painel admin: CRUD de atleta e usuário, criar e configurar edição, inscrições, fechar inscrições (grava a categoria), sortear, lançar e corrigir súmula, confirmar chave, encerrar edição e gerar pontuações.
5. Painel jogador: três abas, súmula só do próprio jogo, ranking, histórico com pontuação expirada visível e fora da soma.
6. Draw nos dois painéis, o mesmo componente.

## Pronto quando

- Os testes dos serviços cobrem: 12 pessoas em 4 trios e o cruzamento A×C / B×D; 8 pessoas em 2 trios + 1 dupla com potes; 10 pessoas com um quarteto; chave de 3 grupos com duas folgas; set inválido recusado; ranking com 16 resultados usando só as 8 maiores dentro de 4 meses; categoria Smash a partir de 16 confirmados; súmula recusada para quem não está no jogo.
- Um admin consegue abrir uma sexta, inscrever 12 pessoas, sortear, jogar grupos e mata-mata até o campeão e ver o ranking.
- Um jogador logado, um dos dois do jogo, grava a súmula. Outro jogador não grava. Os dois painéis mostram o mesmo Draw.

Não faça inscrição por link, placar ponto a ponto, disputa de 3º, rateio, agenda de mesas, nem mais de um rachão além da Life Pong BH.
