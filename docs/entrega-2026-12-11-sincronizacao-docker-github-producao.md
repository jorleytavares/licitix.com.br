# Entrega — sincronização Docker, GitHub e produção

Data: 2026-12-11
Branch: `master`
Fonte de verdade: repositório GitHub `jorleytavares/licitix.com.br`

## Regra de atualização

O branch `master` é a fonte de verdade. O GitHub Actions valida o código em cada push e pull request. A produção permanece em cPanel e usa `.cpanel.yml` como regra de publicação.

O deploy cPanel copia apenas os diretórios e arquivos de runtime, exige PHP 8.4+, instala dependências sem `dev`, executa migrações, migra documentos antigos para o disco privado, atualiza caches e recria o link `public_html`. O deploy não executa seeders nem cria credenciais padrão.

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

## Pendências de produção

O código e a regra de publicação estão prontos para o push. Ainda é necessário confirmar no painel/log do cPanel que o repositório está conectado ao `master` e que o hook executou com PHP 8.4+. A URL pública e os logs do servidor não estavam disponíveis nesta sessão; portanto, a publicação efetiva e a verificação pública ficam como etapa de homologação pós-push.

Após a publicação, conferir `/up`, login, radar, downloads privados e o log do cPanel. Se certidões já existirem no disco público, o comando de migração deve ser acompanhado no log.
