# Rachão da Life Pong BH — spec inicial

Versão 1.1 · 18 dez 2026

Sistema para organizar o rachão semanal de tênis de mesa da Life Pong BH. Cada sexta é uma edição. Os atletas permanecem cadastrados entre as edições. Dentro de uma edição, o caminho é fase de grupos e depois mata-mata.

Esta spec descreve o comportamento do produto. A implementação (stack, telas finais, banco) vem depois.

## 1. Objetivo

O administrador consegue:

- criar a edição do rachão e configurar teto, modelo de grupos, data e local
- inscrever atletas, sortear grupos e confirmar a chave

O jogador logado consegue:

- ver a edição nas abas Inscrições, Grupos e Draw
- preencher a súmula de um jogo em que ele é um dos dois atletas
- ver o ranking do rachão, somado no estilo WTT

O administrador é um usuário com a flag `admin`. Sem essa flag, o usuário não cria nem configura edição.

## 2. Glossário

| Termo | Significado |
| --- | --- |
| Rachão | A competição contínua. Nesta spec existe um: Life Pong BH. |
| Edição | Uma ocorrência do rachão, sempre numa sexta, com data própria. |
| Atleta | Pessoa cadastrada. Joga várias edições. |
| Inscrição | Vínculo de um atleta com uma edição. |
| Grupo | Conjunto de 2, 3 ou, no modelo de quarteto, 4 atletas que jogam entre si. |
| Súmula | Placar do jogo, set a set. Qualquer um dos dois atletas da partida lança, logado. |
| Draw | Aba do mata-mata. Diagrama da chave, no estilo das edições da WTT. |
| Admin | Usuário com a flag `admin`. Cria e configura as edições. |
| Partida | Confronto entre dois atletas. Melhor de 5 sets. |
| Set | Parcial jogada até 11 pontos, com diferença mínima de 2. |
| Classificado | 1º ou 2º de um grupo. Só esses entram no mata-mata. |
| Cruzamento | Regra da primeira rodada do mata-mata: o 2º de um grupo pega o 1º de outro. |
| Folga | Bye. O classificado passa de rodada sem jogar e sem placar. |
| Pontuação | Pontos de um atleta numa edição, com a data daquela sexta. |
| Categoria | Nível da edição, no estilo WTT: Contender, Star Contender, Champions ou Smash. |
| Pote | Faixa do ranking no sorteio. Cada grupo recebe um atleta de cada pote. |
| Modelo de grupos | Regra da edição para montar a grade. Uma entre três: trios e duplas, duplas e um trio, sobra em quarteto. |
| WO | Vitória por ausência ou desistência antes do jogo começar. |

## 3. Escopo da v1

Entra:

- cadastro de atletas e login do usuário
- flag `admin` para quem cria e configura a edição
- edições numeradas, uma data por edição, data obrigatoriamente sexta-feira
- inscrição feita pelo admin
- três modelos de grupos, escolhidos por edição, com sorteio por potes do ranking
- três abas em cada edição: Inscrições, Grupos e Draw
- súmula lançada por um dos dois jogadores da partida, logado
- classificação automática do grupo
- geração da chave e o Draw no diagrama
- campeão, vice e histórico simples do atleta
- ranking por pontos, com validade, melhores resultados e quatro categorias no estilo WTT
- mínimo de 4 atletas confirmados para a edição acontecer

Fica para depois (seção 15): inscrição self-service, rateio de custo, placar ponto a ponto, disputa de 3º lugar, agenda automática de mesas.

## 4. Regras do jogo que o sistema aplica

O jogo na mesa segue o tênis de mesa oficial (ITTF). O sistema da v1 garante o formato e o placar. Saque, let, bola na quina e regra de expedite continuam sendo aplicados por quem está jogando; a v1 não arbitra ponto a ponto.

### Partida

- Melhor de 5 sets.
- Ganha quem vencer 3 sets.
- A partida acaba no momento em que um atleta chega a 3 sets. Não existe 4º set depois de um 3 a 0, nem 5º set depois de um 3 a 1.

### Set

Um set é válido quando os dois fatos abaixo são verdadeiros ao mesmo tempo:

- o vencedor tem pelo menos 11 pontos
- a diferença é de pelo menos 2 pontos

Placares válidos: 11–0 até 11–9, e a partir daí só com diferença de 2 (12–10, 13–11, 14–12…).

Placares inválidos, que o sistema recusa: 11–10, 12–11, 10–8, 15–12, set com os dois abaixo de 11.

### WO

- Conta como vitória na partida para classificação e para a chave.
- Entra no histórico marcado como WO.
- Fica de fora do saldo de sets e do saldo de pontos, para não distorcer o desempate.
- No mata-mata, o adversário avança.

### Partida já disputada no grupo

Se os mesmos dois atletas se encontrarem de novo no mata-mata, é um jogo novo. O placar do grupo não é reaproveitado.

## 5. Rachão e edições

Há um rachão fixo:

- nome: Rachão da Life Pong BH
- dia: sexta-feira
- fuso usado na data: America/Sao_Paulo

Cada edição tem:

- número sequencial (1, 2, 3…), único dentro do rachão
- uma data, que precisa cair numa sexta-feira
- `max_jogadores`, inteiro ≥ 4, definido pelo admin naquela edição
- `modelo_grupos`: `trios_e_duplas` (padrão), `duplas_e_trio` ou `sobra_em_quarteto`
- status (seção 11)
- local e observação opcionais

`max_jogadores` é o teto de inscrições confirmadas. Muda de edição para edição. A grade de grupos usa os confirmados da noite, que podem ser menos que o teto. O admin pode baixar o teto enquanto ele continuar maior ou igual ao número já confirmado.

`modelo_grupos` também é da edição. Dá para trocar enquanto os grupos não foram sorteados. O padrão de uma edição nova é `trios_e_duplas`.

Duas edições podem existir ao mesmo tempo em status diferentes (uma encerrada, outra com inscrição aberta). Duas edições não compartilham a mesma data.

## 6. Atletas e inscrição

### Atleta

Campos:

- nome
- apelido (opcional)
- telefone (opcional)
- ativo ou inativo

Atleta inativo continua no histórico e some da lista de inscrição de edições novas.

O mesmo nome pode repetir. O sistema distingue pelo cadastro, e o admin enxerga apelido e histórico para não misturar pessoas.

### Usuário

Todo atleta que lança súmula tem um usuário. O admin também é usuário.

- um usuário liga a no máximo um atleta
- `admin` é uma flag desse usuário, verdadeira ou falsa
- login obrigatório para gravar súmula
- a flag `admin` autoriza criar edição, mudar teto, modelo, data, inscrições, sorteio e chave
- usuário sem a flag não cria edição e não muda a configuração
- o admin pode lançar ou corrigir a súmula de qualquer jogo
- existe ao menos um usuário admin para abrir a primeira edição
- o admin cria o usuário com e-mail e senha inicial; o login é o do Filament

### Súmula

A súmula é o placar da partida, nos sets da seção 4.

- os dois atletas da partida podem lançar, desde que estejam logados
- um dos dois basta; o outro não precisa confirmar
- se os dois editarem, vale o último lançamento
- a súmula guarda quem lançou e quando
- com a edição encerrada, só o admin altera súmula
- o mesmo formulário vale para jogo de grupo e jogo do Draw

### Inscrição

- Um atleta entra no máximo uma vez por edição.
- Confirmados não passam de `max_jogadores` da edição.
- Status da inscrição: `confirmado` ou `ausente`.
- Ausente não ocupa vaga no teto.
- Só `confirmado` entra no sorteio.
- Ausente depois do sorteio: se ainda não houver placar no grupo dele, o admin pode removê-lo e refazer os grupos. Se já houver placar, a saída vira WO nos jogos restantes.

Mínimo para gerar grupos: 4 confirmados. Com 2 ou 3 a edição não acontece.

## 7. Fase de grupos

### Regra comum aos três modelos

Nos modelos 1 e 2 cada grupo tem 2 ou 3 atletas. No modelo 3 também pode haver grupo de 4. Grupo de 1 não existe. Grupo de 5 não existe.

A grade sai dos confirmados, não do teto. A edição só sorteia grupo com 4 ou mais confirmados. As contas de 2 e 3 pessoas nas tabelas abaixo explicam o modelo e não abrem uma edição. Antes de confirmar, a tela mostra o que aquele modelo produz com a lista da noite.

Em qualquer modelo passam o 1º e o 2º do grupo:

- grupo de 2 joga uma partida; o vencedor é o 1º e o perdedor é o 2º
- grupo de 3 joga todos contra todos (3 partidas) e elimina o 3º
- grupo de 4, só no modelo 3, joga todos contra todos (6 partidas) e elimina o 3º e o 4º

O modelo escolhido muda só a grade. A chave do mata-mata não entra nessa escolha.

### Modelo 1 — Trios e duplas (`trios_e_duplas`)

Padrão da edição nova. Enche grupos de 3. A sobra vira dupla. Todo confirmado entra na fase de grupos.

- Múltiplo de 3 (6, 9, 12, 15…): só grupos de 3.
- Sobra 2 (5, 8, 11, 14…): um grupo de 2 e o resto de 3.
- Sobra 1 (4, 7, 10, 13…): dois grupos de 2 e o resto de 3. Uma pessoa sozinha não tem adversário, então o sistema desfaz um trio e junta essa pessoa com a sobra.

| Confirmados | Grupos |
| --- | --- |
| 2 | 1 × 2 |
| 3 | 1 × 3 |
| 4 | 2 × 2 |
| 5 | 1 × 3 + 1 × 2 |
| 6 | 2 × 3 |
| 7 | 1 × 3 + 2 × 2 |
| 8 | 2 × 3 + 1 × 2 |
| 9 | 3 × 3 |
| 10 | 2 × 3 + 2 × 2 |
| 11 | 3 × 3 + 1 × 2 |
| 12 | 4 × 3 |
| N = 3k | k grupos de 3 |
| N = 3k + 2 | k grupos de 3 e 1 grupo de 2 |
| N = 3k + 1, N ≥ 4 | (k − 1) grupos de 3 e 2 grupos de 2 |

Todo confirmado entra num grupo. Ninguém fica de fora e ninguém joga preliminar.

### Modelo 2 — Duplas e um trio (`duplas_e_trio`)

Enche grupos de 2. Só existe grupo de 3 quando o total é ímpar: uma pessoa não forma dupla, então ela entra num único trio com outras duas. Todo confirmado entra num grupo.

- N par (2, 4, 6, 8, 10, 12…): só duplas. Quantidade = N / 2.
- N ímpar (3, 5, 7, 9, 11…): 1 trio e o resto duplas. Duplas = (N − 3) / 2.

| Confirmados | Grupos |
| --- | --- |
| 2 | 1 × 2 |
| 3 | 1 × 3 |
| 4 | 2 × 2 |
| 5 | 1 × 3 + 1 × 2 |
| 6 | 3 × 2 |
| 7 | 1 × 3 + 2 × 2 |
| 8 | 4 × 2 |
| 9 | 1 × 3 + 3 × 2 |
| 10 | 5 × 2 |
| 11 | 1 × 3 + 4 × 2 |
| 12 | 6 × 2 |
| N par | (N / 2) grupos de 2 |
| N ímpar, N ≥ 3 | 1 grupo de 3 e (N − 3) / 2 grupos de 2 |

Com 6, 9 ou 12 confirmados este modelo e o trios e duplas divergem: aqui a noite fica em duplas (com um trio se ímpar); no modelo 1 a noite fica em trios.

### Modelo 3 — Sobra em quarteto (`sobra_em_quarteto`)

A grade começa em trios. A sobra vira quarteto, puxando gente que estaria num trio. Todo confirmado entra num grupo. Não há jogo de vaga antes.

- Múltiplo de 3 (6, 9, 12, 15…): só trios.
- Sobra 1 (4, 7, 10, 13…): um quarteto e o resto trios. A pessoa que sobra junta com outras três.
- Sobra 2, com 8 ou mais (8, 11, 14…): dois quartetos e o resto trios. Um quarteto só absorve uma sobra; duas sobras pedem dois quartetos.
- 5 confirmados: ainda não cabem dois quartetos. Fica um quarteto e uma dupla.
- 2 confirmados: uma dupla.

| Confirmados | Grupos |
| --- | --- |
| 2 | 1 × 2 |
| 3 | 1 × 3 |
| 4 | 1 × 4 |
| 5 | 1 × 4 + 1 × 2 |
| 6 | 2 × 3 |
| 7 | 1 × 3 + 1 × 4 |
| 8 | 2 × 4 |
| 9 | 3 × 3 |
| 10 | 2 × 3 + 1 × 4 |
| 11 | 1 × 3 + 2 × 4 |
| 12 | 4 × 3 |
| 13 | 3 × 3 + 1 × 4 |
| 14 | 2 × 3 + 2 × 4 |
| N = 3k | k grupos de 3 |
| N = 3k + 1, N ≥ 4 | (N − 4) / 3 grupos de 3 e 1 grupo de 4 |
| N = 3k + 2, N ≥ 8 | (N − 8) / 3 grupos de 3 e 2 grupos de 4 |

O quarteto joga 6 partidas. Cada um dos quatro joga 3. Num trio, cada um joga 2. A noite alonga para quem cair no quarteto. Classificam os dois primeiros, como nos outros grupos.

### Os três lado a lado

| Confirmados | Trios e duplas | Duplas e um trio | Sobra em quarteto |
| --- | --- | --- | --- |
| 8 | 2 trios + 1 dupla | 4 duplas | 2 quartetos |
| 9 | 3 trios | 1 trio + 3 duplas | 3 trios |
| 10 | 2 trios + 2 duplas | 5 duplas | 2 trios + 1 quarteto |
| 12 | 4 trios | 6 duplas | 4 trios |

### Sorteio

O sorteio usa o ranking do rachão para equilibrar os grupos. A força fica espalhada: cada grupo recebe um cabeça de chave, um do meio e, quando o grupo tem vaga, um dos mais baixos. O acaso escolhe o grupo dentro do pote, não quem é forte.

Com um grupo só, não há pote. Todo mundo entra nele.

Com dois ou mais grupos:

1. A grade de tamanhos já está definida pelo modelo da edição.
2. Os confirmados entram na ordem do ranking na hora do sorteio. Quem tem pontuação válida vem na frente. Quem não tem vai para o fim, em ordem sorteada entre eles. O desempate do ranking é o da seção 18.
3. Os potes são fatias dessa lista. O pote 1 tem um atleta por grupo: os melhores, as cabeças de chave. O pote 2 tem os próximos, também um por grupo. O pote 3 só existe para grupos que ainda têm a terceira vaga. O pote 4 só para grupo de 4.
4. Dentro de cada pote, o sorteio manda um atleta para cada grupo que ainda tem vaga. Nenhum grupo recebe dois do mesmo pote.

Exemplo com 12 confirmados e 4 grupos de 3:

| Pote | Quem | Para onde |
| --- | --- | --- |
| 1 | os 4 melhores do ranking | um em cada grupo |
| 2 | os 4 do meio | um em cada grupo |
| 3 | os 4 piores | um em cada grupo |

Cada grupo fica com um forte, um do meio e um mais baixo. O sorteio não coloca os quatro melhores juntos.

Exemplo com 8 confirmados em 2 trios e 1 dupla (3 grupos):

| Pote | Quem | Grupos que recebem |
| --- | --- | --- |
| 1 | os 3 melhores | os três grupos |
| 2 | os 3 seguintes | os três grupos |
| 3 | os 2 últimos | só os dois trios |

A dupla fica com uma cabeça e um do meio. O mais baixo cai num trio.

O grupo guarda o pote e a posição no ranking de cada atleta, para a tela mostrar de onde ele saiu.

- Grupos recebem letras A, B, C, D na ordem em que forem criados.
- Antes do primeiro placar, o admin pode trocar atletas entre grupos.
- A troca mantém o tamanho de cada grupo. A tela continua mostrando o pote, para o admin ver se a troca juntou dois do mesmo pote.
- O primeiro placar lançado trava o sorteio.

### Jogos dentro do grupo

Todos contra todos, uma vez:

- grupo de 2: 1 partida. O vencedor é o 1º e o perdedor é o 2º. Os dois se classificam.
- grupo de 3: 3 partidas. Cada atleta joga 2.
- grupo de 4: 6 partidas. Cada atleta joga 3.

### Classificados

Passam os dois primeiros de cada grupo. O 3º de um trio está eliminado. O 3º e o 4º de um quarteto estão eliminados.

## 8. Classificação do grupo

Critérios, nesta ordem, no estilo da competição por equipes / grupos da ITTF:

1. Número de vitórias.
2. Confronto direto, quando exatamente dois atletas empatam em vitórias.
3. Se três ou mais empatam em vitórias: razão de sets entre os empatados (sets ganhos ÷ sets perdidos), só nos jogos entre eles.
4. Ainda empatados: razão de pontos entre os empatados (pontos ganhos ÷ pontos perdidos).
5. Ainda empatados: razão de sets em todos os jogos do grupo.
6. Ainda empatados: razão de pontos em todos os jogos do grupo.
7. Ainda empatados: sorteio registrado pelo sistema, visível na prévia.

Regras da razão:

- WO não entra na conta de sets nem de pontos.
- Quem não perdeu set nenhum, contra quem perdeu algum, fica na frente (divisão por zero tratada como razão infinita).
- A mesma regra vale para pontos.

O 1º e o 2º saem dessa ordem. A posição é a semente no mata-mata.

Quando a fase de grupos termina (toda partida do grupo com vencedor), a classificação congela.

## 9. Mata-mata

Uma forma só, para toda edição. Não há segunda chave configurável.

Cada grupo manda 2 classificados. A chave cabe 2, 4, 8 ou 16 jogadores. Quando o total não é um desses, a chave sobe para o próximo e a diferença vira folga (bye). Cortar gente numa preliminar, em vez de dar folga, deixa o mesmo número de pessoas esperando. Por isso a spec não oferece as duas.

| Grupos | Classificados | Chave | Folgas | Jogos reais na abertura |
| --- | --- | --- | --- | --- |
| 1 | 2 | final | 0 | a final |
| 2 | 4 | semi e final | 0 | 2 semis |
| 3 | 6 | quartas | 2 | 2 jogos |
| 4 | 8 | quartas | 0 | 4 quartas |
| 5 | 10 | oitavas | 6 | 2 jogos |
| 6 | 12 | oitavas | 4 | 4 jogos |
| 7 | 14 | oitavas | 2 | 6 jogos |
| 8 | 16 | oitavas | 0 | 8 oitavas |

A folga aparece na chave como passagem. Não tem placar. O jogador entra na rodada seguinte.

### Quem folga

1. Todos os 1º lugares folgam antes de qualquer 2º.
2. Se há mais 1ºs do que folgas, folgam os de melhor campanha no grupo: razão de sets, depois razão de pontos, depois sorteio registrado.
3. Se ainda sobra folga (5 grupos: 6 folgas e só 5 primeiros), a folga restante vai ao 2º de melhor campanha.
4. WO não entra na razão de sets nem de pontos.

A campanha que ordena as folgas é a mesma conta para 1º e para 2º. Compara só quem disputa a mesma vaga: 1º com 1º, 2º com 2º.

1. Razão de sets no grupo: sets ganhos ÷ sets perdidos.
2. Empate na razão de sets: razão de pontos, pontos ganhos ÷ pontos perdidos.
3. Ainda empatados: sorteio registrado, visível na prévia.

Quem não perdeu set fica na frente de quem perdeu. Quem não tem set contável (o único jogo foi WO) fica atrás de quem jogou sets. Dois sem set contável caem no sorteio.

O tamanho do grupo não entra na conta. A dupla joga um jogo só, e o 2º perdeu esse jogo, então a razão de sets dele é no máximo 2÷3. Isso pode ser melhor do que um 2º de trio ou quarteto que apanhou mais feio, e pior do que um 2º que venceu alguém no grupo.

Exemplo, uma folga para três segundos:

| 2º | Grupo | Sets | Razão |
| --- | --- | --- | --- |
| Bruno | trio | ganhou 4, perdeu 3 | 4÷3 |
| Eva | dupla | ganhou 2, perdeu 3 (perdeu de 2 a 3) | 2÷3 |
| Hugo | quarteto | ganhou 1, perdeu 9 | 1÷9 |

A folga é do Bruno. A Eva, mesmo vindo de dupla, fica na frente do Hugo. Se a Eva tivesse perdido de 0 a 3, a razão seria 0 e ela iria para o fim.

A prévia avisa quantas folgas são, quem ficou com cada uma e se algum jogo da abertura ficou 2º × 2º.

### Chave fechada

**1 grupo.** Final: 1º × 2º. Jogo novo, mesmo já tendo se enfrentado no grupo.

**2 grupos.**

| Rodada | Jogo |
| --- | --- |
| Semi | A1 × B2 |
| Semi | B1 × A2 |
| Final | vencedores |

**4 grupos.** A cruza com C, B cruza com D. O 2º pega o 1º do outro grupo.

| Rodada | Jogo |
| --- | --- |
| Quartas | A1 × C2 |
| Quartas | C1 × A2 |
| Quartas | B1 × D2 |
| Quartas | D1 × B2 |
| Semi | vencedor (A1×C2) × vencedor (C1×A2) |
| Semi | vencedor (B1×D2) × vencedor (D1×B2) |
| Final | vencedor da semi A×C × vencedor da semi B×D |

A1 e A2 podem se encontrar na semi. A proteção de não repetir o grupo vale na primeira rodada.

**8 grupos.** Dois blocos no mesmo desenho:

| Oitavas | Cruza |
| --- | --- |
| A1 × C2 e C1 × A2 | A × C |
| B1 × D2 e D1 × B2 | B × D |
| E1 × G2 e G1 × E2 | E × G |
| F1 × H2 e H1 × F2 | F × H |

Quartas: vencedor de A×C, vencedor de B×D, vencedor de E×G, vencedor de F×H.
Semis: (A×C) × (B×D) e (E×G) × (F×H).
Final: vencedores das semis.

Entre dois grupos X e Y que se cruzam, os jogos são X1×Y2 e Y1×X2. Nos blocos de quatro, a 1ª letra cruza com a 3ª e a 2ª com a 4ª.

### 3 grupos — a folga no caso mais comum

Seis classificados, chave de 8, duas folgas. As folgas vão aos dois 1ºs de melhor campanha. O outro 1º joga.

Exemplo: campanha A1 melhor que B1, B1 melhor que C1. Folgam A1 e B1.

| Rodada | Jogo |
| --- | --- |
| Quartas | C1 × B2 |
| Quartas | A2 × C2 |
| Quartas | A1 folga |
| Quartas | B1 folga |
| Semi | A1 × vencedor (C1×B2) |
| Semi | B1 × vencedor (A2×C2) |
| Final | vencedores |

A2 × C2 é 2º contra 2º. Com duas folgas, sobra um 1º para três 2ºs, então um jogo da abertura fica assim. A prévia mostra isso antes de travar.

O 1º que folga fica na metade oposta ao 2º do próprio grupo: A1 não cai no mesmo lado de A2, B1 não cai no mesmo lado de B2.

### 5, 6 e 7 grupos

Mesma regra de folga e de cruzamento.

- **5 grupos.** Dez classificados, seis folgas. Os cinco 1ºs folgam, e também o 2º de melhor campanha. Abrem dois jogos, os quatro 2ºs que restaram, 2º × 2º. Os dois vencedores entram nas quartas com os seis que folgaram.
- **6 grupos.** Doze classificados, quatro folgas para os quatro melhores 1ºs. Os outros dois 1ºs jogam a abertura, cada um contra um 2º de outro grupo. O que sobrar de 2º joga entre si.
- **7 grupos.** Quatorze classificados, duas folgas para os dois melhores 1ºs. Na abertura, 1º enfrenta 2º de outro grupo sempre que houver 2º disponível.

Na montagem dos jogos reais, a ordem é:

1. Cada 1º que vai jogar pega um 2º de outro grupo. Se o parceiro de cruzamento (A com C, B com D, E com G, F com H) ainda está livre, é ele.
2. Os 2ºs que sobrarem jogam entre si, de grupos diferentes.
3. Dois do mesmo grupo não se enfrentam nessa rodada.

A chave só é gerada com todos os grupos encerrados. O admin confirma a prévia. Depois disso, corrigir é editar placar. Uma chave nova exige apagar os resultados do mata-mata.

### Rodadas

| Classificados na chave, já com as folgas | Rodadas |
| --- | --- |
| 2 | final |
| 4 | semi, final |
| 8 | quartas, semi, final |
| 16 | oitavas, quartas, semi, final |

Não há disputa de 3º lugar na v1. Quem perde na semi fica como semifinalista, sem ordem entre os dois.

## 10. Exemplo — 12 atletas

Grupos depois do sorteio e dos jogos:

| Grupo | 1º | 2º | eliminado |
| --- | --- | --- | --- |
| A | Ana | Bruno | Caio |
| B | Duda | Eva | Fábio |
| C | Gabi | Hugo | Ivo |
| D | João | Karen | Leo |

Quartas:

- Ana × Hugo
- Gabi × Bruno
- Duda × Karen
- João × Eva

Supondo que passam Ana, Bruno, Duda e João:

Semis:

- Ana × Bruno (os dois saíram do grupo A; o cruzamento adiou esse reencontro)
- Duda × João

Final:

- vencedor da primeira semi × vencedor da segunda

## 11. Ciclo de vida da edição

```text
rascunho
  → inscricoes_abertas
  → inscricoes_fechadas
  → grupos_definidos
  → fase_grupos
  → mata_mata
  → encerrada
```

Também existe `cancelada`, a partir de qualquer status anterior a `encerrada`.

| Transição | Condição |
| --- | --- |
| Abrir inscrições | Data é uma sexta |
| Fechar inscrições | Pelo menos 4 confirmados |
| Definir grupos | Sorteio gerado e confirmado, com 4 ou mais confirmados |
| Iniciar fase de grupos | Grupos travados |
| Ir ao mata-mata | Toda partida de grupo tem vencedor e a chave foi confirmada |
| Encerrar | A final tem vencedor |

Voltar um status só é permitido enquanto isso não apaga placar. Refazer grupos ou chave com placar já lançado pede confirmação explícita e apaga os resultados da fase afetada.

## 12. Modelo de dados

Nomes em português, sem amarrar ainda a um banco específico.

### Atleta

- `id`
- `usuario_id` opcional até o atleta precisar logar
- `nome`
- `apelido` opcional
- `telefone` opcional
- `ativo`
- `criado_em`

### Usuario

- `id`
- `email` único
- `admin` (falso por padrão)
- `criado_em`

Um usuário com atleta joga e pode lançar súmula. `admin` verdadeiro cria e configura edições. A mesma pessoa pode ser as duas coisas.

### Rachao

- `id`
- `nome`
- `dia_semana` fixo em sexta
- `ranking_validade_meses` (padrão 4)
- `ranking_melhores` (padrão 8)
- tabelas de pontos das quatro categorias, com os padrões da seção 18

### Edicao

- `id`
- `rachao_id`
- `numero`
- `data`
- `max_jogadores` (inteiro ≥ 4)
- `modelo_grupos` (`trios_e_duplas` | `duplas_e_trio` | `sobra_em_quarteto`)
- `categoria` (`contender` | `star_contender` | `champions` | `smash`), gravada ao fechar as inscrições
- `status`
- `local` opcional
- `observacao` opcional

Único: (`rachao_id`, `numero`) e (`rachao_id`, `data`).

### Inscricao

- `id`
- `edicao_id`
- `atleta_id`
- `status` (`confirmado` | `ausente`)

Único: (`edicao_id`, `atleta_id`).

### Grupo

- `id`
- `edicao_id`
- `letra`

### GrupoAtleta

- `grupo_id`
- `atleta_id`
- `posicao` (1 a 4; vazia até o grupo encerrar)
- `pote` (1 a 4; vazio quando a edição tem um grupo só)
- `posicao_ranking` (lugar no ranking na hora do sorteio; vazio se não tinha pontuação válida)

A posição é calculada. Pode ficar gravada quando o grupo fecha, para a chave não mudar se alguém reeditar um placar antigo por engano. Reedição de placar de grupo já encerrado reabre o grupo, recalcula a posição e invalida a chave se ela já existia.

### Partida

- `id`
- `edicao_id`
- `fase` (`grupos` | `oitavas` | `quartas` | `semi` | `final`)
- `grupo_id` (preenchido só na fase de grupos)
- `rodada`
- `slot` (posição na chave)
- `atleta_a_id` opcional
- `atleta_b_id` opcional
- `vencedor_id` opcional
- `status` (`pendente` | `encerrada` | `wo` | `bye`)
- `partida_origem_a_id` opcional
- `partida_origem_b_id` opcional
- `mesa` opcional (rótulo livre, por exemplo "Mesa 1")
- `sumula_usuario_id` opcional
- `sumula_em` opcional

`bye`: um dos lados é vazio e o outro avança.
`wo`: os dois lados existem, um é declarado vencedor, sem sets.

### SetPlacar

- `id`
- `partida_id`
- `numero` (1 a 5)
- `pontos_a`
- `pontos_b`

Só entram os sets jogados. Uma vitória por 3 a 1 tem quatro linhas.

### Pontuacao

Uma linha por atleta por edição encerrada.

- `id`
- `edicao_id`
- `atleta_id`
- `data` (a data da edição, a sexta)
- `colocacao` (`campeao` | `vice` | `semi` | `quartas` | `oitavas` | `grupos`)
- `categoria`
- `pontos`

Único: (`edicao_id`, `atleta_id`). O valor de `pontos` fica gravado no encerramento. Mudar a tabela da categoria depois não reescreve edição já encerrada.

## 13. Validações

- Data da edição é sexta-feira no fuso America/Sao_Paulo.
- `max_jogadores` é inteiro ≥ 4, e não fica abaixo dos confirmados já inscritos.
- Menos de 4 confirmados não fecha inscrição nem gera grupos.
- `modelo_grupos` é um dos três valores. Mudar o modelo depois do sorteio dos grupos exige apagar os grupos.
- Grupo de 4 só existe em `sobra_em_quarteto`, no máximo dois por edição. Nesse modelo o grupo tem 2, 3 ou 4 atletas.
- Nos outros modelos, grupo fora de {2, 3} é recusado.
- Nova confirmação é recusada quando os confirmados já atingiram `max_jogadores`.
- Inscrição duplicada do mesmo atleta na mesma edição é recusada.
- Atleta inativo não entra em edição nova.
- Set fora da regra da seção 4 é recusado.
- Não se grava o 4º set se alguém já tem 3 sets, nem o 5º se a partida já acabou em 3 a 1.
- Partida de grupo referencia dois atletas daquele grupo.
- Mata-mata só recebe classificados, respeitando a chave gerada.
- O vencedor declarado é quem ganhou mais sets, e esse número é pelo menos 3.
- Não se encerra a edição sem vencedor da final.
- Súmula sem usuário logado é recusada.
- Súmula de quem não é um dos dois atletas da partida é recusada, salvo se o usuário tem `admin`.
- Com a edição `encerrada`, súmula de quem não é admin é recusada.

## 14. Telas da v1

Cada edição abre numa página com três abas: **Inscrições**, **Grupos** e **Draw**. As três mostram a mesma edição. Quem está logado vê as abas. O admin, nas mesmas abas, configura o que a flag permite.

### Inscrições

Lista dos atletas da edição, com confirmado ou ausente. O admin busca um atleta, cadastra um novo, marca presença e mexe no teto. Jogador sem `admin` só consulta a lista.

### Grupos

Grade dos grupos, jogos e classificação. Cada jogo abre a súmula. O admin gera o sorteio, troca atletas e confirma a grade. A classificação atualiza quando uma súmula é salva.

### Draw

Diagrama horizontal da chave, no estilo das chaves publicadas pela WTT. A leitura vai da esquerda para a direita: a primeira rodada na coluna da esquerda, a final na coluna da direita.

Cada jogo é um cartão com duas linhas. Em cada linha, o nome do atleta e, à direita, quantos sets ele venceu (3, 1, 0). A origem do grupo aparece entre parênteses, como `(A1)` ou `(C2)`. Uma linha liga o cartão ao cartão da rodada seguinte, e o vencedor ocupa uma das duas linhas de lá.

Folga: a outra linha do cartão diz Folga, sem número. O atleta já aparece no cartão da próxima rodada.

Jogo ainda sem os dois nomes: a linha espera o vencedor do cartão anterior.

O cartão abre a súmula, com o placar de cada set. Se o usuário logado é um dos dois atletas, ou é admin, ele edita. Os outros só leem. A chave rola para o lado quando as colunas não cabem na tela.

O admin confirma a prévia da chave nesta aba, antes dos jogos do mata-mata começarem.

### Fora das três abas

- **Edições** — lista por número e data, com status e campeão. O admin cria a edição a partir daqui.
- **Atleta** — edições que jogou, títulos, vitórias, derrotas e as pontuações, com data e as que já expiraram.
- **Ranking** — lista do rachão. Total das melhores pontuações ainda válidas, e quais edições entraram na soma.

A mesa é um campo opcional no jogo. A v1 não monta horário.

## 15. Fora da v1

- inscrição aberta por link
- rateio do custo da sessão
- placar ponto a ponto, com indicador de saque a cada 2 pontos e a cada ponto no 10–10
- disputa de 3º lugar
- agenda automática quando há mais de uma mesa
- mais de um rachão além da Life Pong BH (o modelo já deixa `Rachao` separado de `Edicao`, para isso caber depois sem refazer o desenho)

## 16. Decisões já tomadas nesta spec

- Quem cria e configura a edição é o usuário com `admin`.
- Qualquer um dos dois atletas do jogo lança a súmula, logado. O admin também lança e corrige.
- Cada edição tem as abas Inscrições, Grupos e Draw.
- O Draw é o diagrama horizontal da chave: cartão com os dois atletas e os sets vencidos, linha até a rodada seguinte.
- Cada edição tem `max_jogadores` e `modelo_grupos` próprios. A grade usa os confirmados, mesmo abaixo do teto.
- O padrão é `trios_e_duplas`: maximiza trios; a sobra vira dupla; todo confirmado entra num grupo.
- `duplas_e_trio` maximiza duplas; só há um trio quando o total é ímpar.
- `sobra_em_quarteto` começa em trios. Sobra 1 vira um quarteto. Sobra 2, a partir de 8 pessoas, vira dois quartetos. Com 5, fica um quarteto e uma dupla.
- Sorteio por potes do ranking. O pote 1 são as cabeças de chave, uma por grupo. O acaso só escolhe em qual grupo cada um do pote cai.
- Grupo de 2 classifica os dois. A partida só define 1º e 2º.
- A formação de grupos não depende da chave.
- O mata-mata tem uma forma só: chave de 2, 4, 8 ou 16, e folga (bye) até completar. A folga vai primeiro aos 1ºs de melhor campanha.
- 4 grupos cruzam A×C e B×D. 2 grupos cruzam A×B. 3 grupos usam duas folgas, como na seção 9.
- WO conta vitória e não entra no saldo de sets/pontos.
- Não há jogo de 3º lugar.
- O ranking soma, no máximo, as 8 maiores pontuações ainda válidas. A validade padrão é 4 meses a partir da data da edição. Os dois números são configuração do rachão.
- A tabela de pontos depende da categoria da edição: Contender, Star Contender, Champions ou Smash. A categoria sai do número de confirmados ao fechar as inscrições.

## 17. Perguntas em aberto

Respostas aqui mudam pouco o modelo, e mudam o produto:

1. No dia do rachão a lista fecha na mesa, ou as pessoas confirmam presença antes da sexta?
2. Quer jogo de 3º lugar?
3. O sistema precisa ajudar a dividir o valor da sessão?
4. Quantas mesas rodam em paralelo numa sexta típica?

## 18. Ranking

O ranking é do rachão, não de uma edição. Cada edição encerrada gera uma pontuação por atleta que jogou. A data dessa pontuação é a data da edição, a sexta. O total de um atleta, no dia em que se olha o ranking, usa só pontuações ainda válidas, e dentre elas só as maiores.

Dois números são configuração do rachão, editados pelo admin:

- `ranking_validade_meses`, padrão **4**. A pontuação da edição vale enquanto a data de hoje é anterior à data da edição mais essa quantidade de meses. No dia em que completa o prazo, ela sai do total e continua visível no histórico como expirada.
- `ranking_melhores`, padrão **8**. Entram no total as maiores pontuações válidas, até esse limite. Quem tem 4 resultados válidos soma os 4. Quem tem 16 soma os 8 maiores. As outras ficam no histórico e fora da soma.

Não há mínimo de edições para aparecer. Quem não tem pontuação válida não entra na lista.

### Quanto vale a edição

A edição ganha uma categoria ao fechar as inscrições, pelo número de confirmados. O nome segue a WTT, com o prefixo Rachão.

| Confirmados | Categoria | Código |
| --- | --- | --- |
| 4 a 7 | Rachão Contender | `contender` |
| 8 a 11 | Rachão Star Contender | `star_contender` |
| 12 a 15 | Rachão Champions | `champions` |
| 16 ou mais | Rachão Smash | `smash` |

A categoria fica gravada na edição. Os pontos de cada atleta nascem dessa tabela, pela fase em que a pessoa parou. Semifinalistas levam o mesmo valor. Folga não dá pontos. Quem perde depois da folga leva os pontos da fase em que saiu.

| Onde parou | Contender | Star Contender | Champions | Smash |
| --- | --- | --- | --- | --- |
| Campeão | 50 | 100 | 150 | 200 |
| Vice | 30 | 60 | 90 | 120 |
| Semifinal | 20 | 40 | 60 | 80 |
| Quartas | 10 | 20 | 30 | 40 |
| Oitavas | 5 | 10 | 15 | 20 |
| Fase de grupos | 3 | 5 | 8 | 10 |

Star Contender é a noite de referência, a tabela 100, 60, 40, 20, 10 e 5. As outras três são os degraus em volta dela. O admin pode editar os números. Edição já encerrada guarda a categoria e os pontos de quando fechou.

Eliminado no grupo leva a linha de grupos: o 3º de um trio, o 3º e o 4º de um quarteto. O 2º de uma dupla segue no mata-mata e leva os pontos de onde sair lá. Quem não chegou a jogar e não tem colocação não ganha linha de pontuação.

### Desempate da lista

1. Soma das pontuações que entraram.
2. Maior pontuação individual entre as que entraram.
3. Data mais recente entre as que entraram.
4. Nome do atleta.

### Quando grava

A pontuação nasce quando a edição passa a `encerrada`. Reabrir e encerrar de novo recalcula as linhas daquela edição. Mudar validade ou a quantidade de melhores resultados muda o total na hora, sem regravar as linhas. Mudar a tabela de uma categoria vale para as edições que encerrarem depois da mudança.

## 19. Desenvolvimento

A aplicação será feita em **Laravel** com **Filament PHP**, nas versões estáveis no início do código. Interface em português. Datas no fuso America/Sao_Paulo. Banco relacional via Laravel.

Dois painéis Filament:

- **Admin**, para usuário com `admin`: edições, atletas, usuários, inscrições, sorteio, chave, correção de súmula, categorias e ranking.
- **Jogador**, para usuário logado: abas Inscrições, Grupos e Draw da edição, súmula dos próprios jogos, ranking e o próprio histórico.

A súmula do jogador só abre edição quando ele é um dos dois atletas da partida. O Draw é a página do mata-mata no painel do jogador, no diagrama da seção 14. O admin vê o mesmo diagrama e confirma a prévia.

O que esta spec já fecha basta para começar esse código. Ficam de fora, de propósito, os itens da seção 15. As perguntas da seção 17 não travam a primeira versão: inscrição continua com o admin, o sorteio usa os potes do ranking, não há jogo de 3º, não há rateio nem agenda de mesas.
