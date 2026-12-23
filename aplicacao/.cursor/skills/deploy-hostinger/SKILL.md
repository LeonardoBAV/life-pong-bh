---
name: deploy-hostinger
description: Publica atualizações do Rachão da Life Pong BH na VPS Hostinger já configurada. Use quando o usuário pedir deploy, publicar, atualizar o servidor, subir a mudança, ou falar de Hostinger, hPanel ou da VPS srv1287171.
---

# Deploy na VPS Hostinger

O site de produção é este projeto Laravel, em `/var/www/life-pong` na VPS. O Nginx do host escuta a porta 80. Outros projetos Docker (por exemplo o loomix) usam outras portas e ficam no ar.

## Servidor

| Item | Valor |
| --- | --- |
| Painel | https://hpanel.hostinger.com/vps/1287171/overview |
| Hostname | srv1287171.hstgr.cloud |
| IPv4 | 31.97.246.80 |
| SSH | `ssh -i ~/.ssh/id_ed25519 -o IdentitiesOnly=yes root@31.97.246.80` |
| App | `/var/www/life-pong` |
| Público | http://31.97.246.80 e http://srv1287171.hstgr.cloud |
| Admin | http://31.97.246.80/admin |
| Jogador | http://31.97.246.80/jogador |
| PHP | 8.4 (`php8.4-fpm`, socket `/run/php/php8.4-fpm.sock`) |
| Banco | SQLite em `/var/www/life-pong/database/database.sqlite` |
| SO | Ubuntu 25.10, plano KVM 2, São Paulo |

A chave pública desta máquina já está nas chaves SSH da VPS. Se o SSH recusar a chave, abra o hPanel em Chaves SSH e confira `~/.ssh/id_ed25519.pub`. Não redefina a senha root e não pare containers de outros projetos.

## Publicar a atualização

Rode o script a partir de qualquer diretório. Ele compila o Vite, envia o código, instala dependências PHP no servidor, migra e recarrega o PHP.

```bash
aplicacao/.cursor/skills/deploy-hostinger/scripts/deploy.sh
```

O script preserva no servidor:

- `.env` e `APP_KEY`
- `database/database.sqlite`
- `storage/app`, logs e cache de framework
- `public/hot` e `public/storage`

Não copie o SQLite local por cima do de produção. O banco local tem dados de desenvolvimento.

Depois do script, confira `http://31.97.246.80/` e a tela que a mudança altera. Se a mudança for de CSS ou Blade público, o script já rodou `npm run build`.

## O que não fazer

- Não use `rsync` do `database.sqlite` nem do `.env`.
- Não rode `docker compose down` na VPS. A porta 80 é do Nginx, não de um container deste app.
- Não apague o rachão nem as tabelas de pontos. A home chama `Rachao::atual()` e quebra sem esse registro.
- Não limpe a base sem o usuário pedir nesta conversa. Quando pedir, use o script de limpeza abaixo.

## Limpar a base

Só quando o usuário pedir para zerar produção. Mantém o primeiro usuário `admin`, o rachão e as tabelas de pontos. Apaga atletas, edições, partidas, pontuações e os demais usuários.

```bash
aplicacao/.cursor/skills/deploy-hostinger/scripts/limpar-base.sh
```
