# Regra de atualização e publicação

## Fonte de verdade

O branch `master` do repositório GitHub é a fonte de verdade para o código publicado. Alterações locais só entram no fluxo depois de revisão, testes e commit. Arquivos `.env`, temporários, binários locais e scripts de debug não fazem parte da entrega.

## Validação local

Antes de publicar:

```bash
composer validate --strict
npm ci --no-audit --no-fund
npm run build
php artisan test --without-tty
docker compose config
```

O ambiente Docker local usa PHP 8.4, MySQL 8.0, fila em banco e scheduler. Para iniciar:

```bash
docker compose up --build -d
docker compose exec app php artisan app:create-admin
```

A aplicação fica em `http://localhost:8080`.

## GitHub e CI

Cada push em `master` e cada pull request executa `.github/workflows/ci.yml`. O CI valida Composer, dependências frontend, build do Vite e a suíte de testes usando SQLite em memória.

## Produção

O projeto atual continua publicado em cPanel. O arquivo `.cpanel.yml` é a regra de deploy: copia somente os diretórios e arquivos de runtime para `/home/curr6441/licitix.com.br`, recria as pastas de runtime do Laravel, reaplica o handler `ea-php84` no `public/.htaccess`, instala dependências sem `dev`, executa migrações, migra certidões antigas para o disco privado, atualiza caches e recria o link público de storage. O domínio adicional `licitix.com.br` deve usar `/home/curr6441/licitix.com.br/public` como DocumentRoot.

A regra não altera `/home/curr6441/public_html`, pois esse caminho pertence ao domínio principal da conta cPanel.

O `.env` de produção é provisionado diretamente no servidor e não é copiado pelo deploy. Na primeira configuração, o arquivo deve conter pelo menos `APP_KEY=` antes de executar `php artisan key:generate --force`; a chave gerada não deve ser exibida, versionada ou transferida para o GitHub. O banco e demais integrações de produção devem permanecer definidos somente nesse `.env`.

O deploy não executa `migrate --seed` e não cria usuário padrão. Para criar um administrador, use:

```bash
php artisan app:create-admin
```

As credenciais devem ser informadas no servidor ou pelo prompt; nunca devem ser versionadas.

## Verificação pós-publicação

1. Conferir o resultado do CI no commit publicado.
2. Conferir o log de deploy do cPanel.
3. Abrir `/up` e a tela de login.
4. Testar login, radar, download privado de proposta e download privado de certidão.
5. Conferir que `public/teste.php`, rotas de debug e arquivos de documentos não estão acessíveis.

## Pendências conhecidas

O deploy fica sincronizado com GitHub e Docker, mas a auditoria técnica ainda registra pendências de arquitetura e dados: deduplicação global do PNCP, RBAC completo, escopo fail-closed em jobs, fila real do radar e migrações antigas destrutivas. Essas pendências não são resolvidas por este mecanismo de publicação.
