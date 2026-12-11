# Entrega — sincronização Docker, GitHub e produção

Data: 2026-12-11
Branch: `master`
Fonte de verdade: repositório GitHub `jorleytavares/licitix.com.br`

## Regra de atualização

O branch `master` é a fonte de verdade. O GitHub Actions valida o código em cada push e pull request. A produção permanece em cPanel e usa `.cpanel.yml` como regra de publicação.

O deploy cPanel copia apenas os diretórios e arquivos de runtime para `/home/curr6441/licitix.com.br`, recria as pastas de runtime do Laravel, reaplica o handler `ea-php84` no `public/.htaccess`, exige PHP 8.4+, instala dependências sem `dev`, executa migrações, migra documentos antigos para o disco privado e atualiza caches. O domínio adicional `licitix.com.br` deve apontar o DocumentRoot para `/home/curr6441/licitix.com.br/public`. O deploy não altera o `public_html` do domínio principal, não executa seeders nem cria credenciais padrão. O `.env` permanece provisionado no servidor e fora do Git; a `APP_KEY` foi gerada pelo Artisan no próprio servidor.

## Entregas realizadas

- Docker reproduzível com PHP 8.4, MySQL 8.0, fila e scheduler.
- Imagem de produção sem dependências de desenvolvimento e sem cache de descoberta contaminado por Pail/Sail.
- Workflow `.github/workflows/ci.yml` com PHP 8.4, Node 22, Composer, build Vite e testes SQLite.
- Armazenamento privado para documentos de propostas e certidões, com rotas de download escopadas por empresa/proposta.
- Remoção de rota/debug público, `public/teste.php` e `public/hello.txt`.
- PNCP com verificação TLS padrão, timeout, retry e logs de falha.
- Seeder sem credenciais padrão e comando interativo `php artisan app:create-admin`.
- Documentação de implantação, ADRs, auditoria e testes de fumaça preservados no repositório.

## Validação executada

- `docker compose config`: passou.
- `docker compose build`: passou para `app`, `queue` e `scheduler`.
- `docker compose ps`: app, queue, scheduler ativos; MySQL saudável.
- `php artisan about` no contêiner: Laravel 12.49.0 / PHP 8.4.28.
- Endpoint Docker `/up`: HTTP 200.
- `php artisan migrate:status`: migrações aplicadas.
- Suíte em contêiner PHP 8.4 com SQLite: 64 testes, 199 asserções, todos aprovados.
- CI do GitHub no commit `bcc4518`: concluído com sucesso.
- Publicação cPanel conectada ao repositório `/home/curr6441/repositories/licitix.com.br`, branch `master`.
- DocumentRoot confirmado em `/home/curr6441/licitix.com.br/public`; o domínio está usando PHP 8.4.
- Produção respondeu HTTP 200 em `/up` e apresentou a tela de login em `/login` após provisionar a `APP_KEY` e atualizar os caches.

## Estado final de produção

O GitHub está sincronizado no commit `b150d86` (`fix: preservar handler php do cpanel`), e o cPanel foi atualizado e publicado a partir do repositório público `jorleytavares/licitix.com.br`, branch `master`, em `/home/curr6441/repositories/licitix.com.br`. O SHA publicado no cPanel é `b150d86e1c539f2419493754f36ef7923d30d76f`. O domínio adicional usa `/home/curr6441/licitix.com.br/public`; a regra de deploy não altera `/home/curr6441/public_html`, que pertence ao domínio principal da conta.

O arquivo de banco existente em produção é SQLite e as migrações estavam aplicadas no momento da publicação. Nenhuma credencial de banco ou usuário administrador foi criada, alterada ou versionada nesta sincronização.

Como validação mínima pós-publicação, `/up` e `/login` foram conferidos depois do deploy final, sem retorno ao erro de plataforma PHP. Permanecem como validações funcionais futuras o login com credencial administrativa, radar e downloads privados; se certidões já existirem no disco público, o comando de migração deve ser acompanhado no log.
