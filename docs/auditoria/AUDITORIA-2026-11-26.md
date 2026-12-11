# Auditoria Técnica — Licitix

**Data:** 26/11/2026 · **Projeto:** `E:\Original\VibeCoding\Em Desenvolvimento\licitix.com.br` · **Modo:** somente leitura
**Referência:** Documentação Técnica Mestre v1.0.0 + ADR-001 a ADR-004
**Método:** leitura de ~110 arquivos (rotas, models, controllers, services, integrações, migrations, seeders, comandos, views-chave, config, testes-chave, lockfiles) e buscas estáticas. A suíte de testes **não foi executada** (ver seção 5).

---

## 1. Resumo executivo

O código existente **não é a plataforma descrita no documento mestre**. É um MVP Laravel 12 / PHP 8.3 / MySQL, em `app/Services` (sem `Modules/`), publicado em cPanel, que cobre **gestão de licitações** (radar PNCP, CRM, propostas, documentos, financeiro). Não há Docker, PostgreSQL, Redis/Horizon, OpenSearch, R2, CI nem camada de integração (Client/Adapter/DTO).

Pontos fortes reais: camada de serviço, FormRequests, `EmpresaScope` em 6 models, documentos de proposta em disco privado, rotas em português, testes de smoke.

**Veredito: NÃO APTO para operar com múltiplos clientes/dados reais** até corrigir os 5 itens bloqueantes (C1, A1, A2, A3, A4). São correções pequenas (≈1–2 dias). **APTO COM RESSALVAS** para continuar como protótipo/validação.

O `AUDIT_REPORT.md` de 30/01 afirma "SEGURO" e "isolamento multi-tenant validado". Os achados abaixo contradizem essa conclusão; trate-o como não confiável.

---

## 2. Nota por eixo (estimativa fundamentada no que foi lido)

| Eixo | Nota | Justificativa |
|---|---|---|
| A. Arquitetura | 5 | Services em uso; porém controllers consultam models direto e `RadarService` tem 21 KB com múltiplas responsabilidades. Sem módulos. |
| B. Integrações | 3 | Sem Client/Adapter/Mapper/DTO/Manager; sem timeout/retry; TLS desligado; stubs com dados falsos. |
| C. Dados | 3 | Sem payload bruto/hash; chave de deduplicação incorreta; licitação pública duplicada por empresa. |
| D. Multitenancy | 4 | Escopo funciona nos 6 models, mas falha em `PropostaDocumento`, é *fail-open* sem usuário autenticado e há `empresa_id = 1` fixo. |
| E. Segurança | 3 | Rota de debug pública, exclusão cross-tenant, TLS off, seed com senha fraca, documentos em disco público, sem RBAC. |
| F. Front-end/UX | 6 | `@vite` correto, sem `{!! !!}`, rotas pt-BR; mas scripts/estilos inline e CDN sem versão fixa. |
| G. Filas/resiliência | 2 | Fila em `database` sem worker definido; busca diária síncrona no scheduler. |
| H. Observabilidade | 2 | Só `/up` padrão; sem `/saude`, sem logs estruturados. |
| I. Infra/deploy | 3 | Deploy por `.cpanel.yml` com `migrate --force`; sem CI, sem Docker. |
| J. IA | N/A | Não implementada. |
| K. Qualidade | 6 | 62 testes declarados (não verificados), há smoke e `Http::fake`; alguns testes usam rede real e `dump()`. |

---

## 3. Achados

Severidade: **CRÍTICA** (dano explorável a dados de outro cliente) · **ALTA** · **MÉDIA** · **BAIXA**. Esforço: P (<½ dia) · M (1–2 dias) · G (>3 dias).

### Bloqueantes

| ID | Sev. | Descrição | Evidência | Doc | Correção | Esf. |
|---|---|---|---|---|---|---|
| **C1** | CRÍTICA | **Exclusão de documento de proposta de outra empresa.** `PropostaDocumento` não tem `EmpresaScope`; o controller faz `findOrFail($id)` direto e o serviço apaga arquivo + registro. Basta estar logado (o registro é aberto) e percorrer IDs. | `routes/web.php:102` · `PropostasController.php:168-174` · `PropostaService.php:22-30` · `Models/PropostaDocumento.php:7-10` | §87 | Buscar via `$proposta->documentos()->findOrFail()` (escopo pela proposta) ou Policy; teste de exclusão cross-tenant. | P |
| **A1** | ALTA | **Rota de debug pública.** `/debug-radar/{id}` está fora do grupo `auth`. Como `EmpresaScope` só atua com usuário logado, `Licitacao::find($id)` devolve registro de **qualquer empresa** a visitante anônimo, e `detalhar()` ainda **grava** itens/arquivos/links e chama o PNCP. | `routes/web.php:20` · `RadarService.php:318-345` (`find` sem escopo, `update`/`create`) · `EmpresaScope.php:13` | §48, §100 | Remover a rota. | P |
| **A2** | ALTA | **TLS desativado** em todas as chamadas ao PNCP (`verify => false`): um intermediário pode alterar dados de licitações. | `PncpIntegration.php:80, 255, 267, 305, 332` | §48 | Remover a opção; instalar CA bundle no ambiente (`curl.cainfo`). | P |
| **A3** | ALTA | **Credencial padrão em seeder "de produção"**: `test@example.com` / `password` como `admin_empresa`, versionado. O README manda rodar `migrate --seed`. | `database/seeders/ProductionUserSeeder.php:31-44` · `README.md` | §47, §79 | Remover; criar admin por comando com senha informada. **Verificar se já foi executado em produção e trocar a senha.** | P |
| **A4** | ALTA | **Certidões (Doc em Dia) em disco `public`.** Ficam acessíveis em `/storage/...` sem autenticação a quem tiver a URL; o deploy executa `storage:link`. A correção anterior cobriu só documentos de proposta. | `DocumentoService.php:33, 53` · `DocumentosController.php:48` · `.cpanel.yml` (`storage:link`) · `SecureDocumentTest.php` (só testa proposta) | §42, §93 | Mover para disco privado + download autenticado, como já é feito em propostas. Migrar arquivos existentes. | M |

### Demais achados

| ID | Sev. | Descrição | Evidência | Doc | Correção | Esf. |
|---|---|---|---|---|---|---|
| D1 | ALTA | **Deduplicação incorreta de licitações.** `codigo_radar = 'PNCP-' + sequencial`, mas o sequencial reinicia por órgão/ano; combinado com `unique(codigo_radar, empresa_id)` e o `exists()` de `RadarService`, contratações de órgãos diferentes **colidem e a segunda é descartada em silêncio**. | `PncpIntegration.php:120` · `RadarService.php:159-164` · migration `2026_01_29_171934_fix_licitacoes_unique_index.php` | §54 | Chave = `cnpj + ano + sequencial` (a mesma já usada no `id`). | M |
| D2 | ALTA | **Licitação pública duplicada por empresa.** Cada tenant guarda uma cópia; impede preços/concorrentes entre empresas e contraria bruto→normalizado→analítico. | `Models/Licitacao.php:42` · `RadarService.php:165-182` | §19, §87 | Tabela global de contratações + tabela de vínculo por empresa (monitorada, etapa, proposta). | G |
| B1 | ALTA | **Sem resiliência:** sem timeout, retry, backoff ou circuit breaker; exceções engolidas (`catch {}`) e `Log::error` comentado, então falha da API vira "lista vazia". | `PncpIntegration.php:36, 48, 96, 121, 236` | §51–53 | `Http::timeout()->retry()`, log estruturado, distinguir "erro" de "sem resultados". | M |
| B2 | ALTA | **Busca diária síncrona no scheduler:** configs × termos × UFs × 4 modalidades × até 5 páginas, sem fila. Em cPanel pode estourar tempo/limite. O "cache geral" é gravado com `empresa_id = 1` fixo. | `RadarService.php:34-143` (em especial 140-141) · `routes/console.php:16-19` | §56, §87 | Jobs na fila por configuração; tabela global (ver D2). | M |
| B3 | MÉDIA | **Integração acoplada ao HTTP e inconsistente:** usa `route()`/`request()` dentro do cliente; `detalharLicitacao` não está em `IntegrationInterface`; `ComprasGovIntegration` e `BancoBrasilIntegration` devolvem **dados falsos** (`rand()`); instanciação com `new` em vez do container. | `PncpIntegration.php:232` · `IntegrationInterface.php` · `ComprasGovIntegration.php` · `BancoBrasilIntegration.php` · `RadarService.php:58-89` | §13–17 | Client/Adapter/Mapper/DTO + `IntegrationManager`; remover stubs. | G |
| B4 | MÉDIA | **Sem payload bruto nem hash;** sem rastreabilidade da sincronização. | (ausência de `integracao_registros`) | §18, §55, §91 | Tabela `integracao_registros` (JSON + hash). | M |
| E1 | ALTA | **Sem RBAC.** `role` é gravado no registro, mas nunca verificado (nenhum `authorize`/Gate/Policy; `app/Policies` vazio). `User::$fillable` inclui `role`, `empresa_id`, `ativo`. | `RegisteredUserController.php:49` · `Models/User.php:20-27` | §49 | Policies por papel; remover campos sensíveis do `$fillable`. | M |
| E2 | MÉDIA | **Escopo de tenant é *fail-open*:** só filtra com usuário autenticado e só define `empresa_id` na criação se autenticado. Em comando/job/rota anônima, nada é filtrado. | `EmpresaScope.php:13` · `Models/Licitacao.php:44-48` (idem nos demais) | §87 | Falhar fechado (exigir contexto de tenant explícito em jobs). | M |
| E3 | MÉDIA | **Rate limiting ausente** na busca do radar (cada request chama o PNCP), na importação e no registro; só há `throttle` nas rotas de verificação de e-mail. | `RadarLicitacoesController.php:23` · `routes/auth.php:43,47` | §94 | `throttle` nas rotas críticas. | P |
| E4 | MÉDIA | **Registro aberto cria empresa com CNPJ aleatório inválido** (`rand`), com risco de colisão no `unique`; e-mail não precisa ser verificado (`MustVerifyEmail` comentado; sem `verified`). | `RegisteredUserController.php:38-42` · `Models/User.php:5` | §48 | Exigir CNPJ válido; ativar verificação de e-mail. | M |
| E5 | MÉDIA | **`.env.tmp` (2,4 KB) na raiz, não coberto pelo `.gitignore`** (só `.env`, `.env.backup`, `.env.production`). Hoje **não está versionado** (o índice só contém `.env.example`), mas pode ser commitado por engano. Não li o conteúdo. | listagem da raiz · `.gitignore` | §47 | Adicionar `.env.*` ao `.gitignore`; apagar o arquivo. | P |
| E6 | MÉDIA | **Dependências de desenvolvimento com 11 vulnerabilidades** (2 críticas, 8 altas, 1 moderada) em `vite`/`launch-editor` etc. O `npm audit --omit=dev` retorna 0 porque **todas** as dependências estão em `devDependencies`, então esse comando é inútil neste projeto. | `package.json` · `npm audit --package-lock-only` | §75 | `npm audit fix`; rodar `npm audit` completo no CI. | P |
| M1 | MÉDIA | **Migrations destrutivas:** `recreate_users/empresas/licitacoes` fazem `dropIfExists`. O deploy roda `migrate --force`; num reset ou restauração parcial, apagam dados. | `2026_01_28_130500_recreate_users_table.php:16` · idem `130000`, `131000` · `.cpanel.yml` | §78 | Consolidar em baseline limpa antes de ter dados reais. | M |
| M2 | MÉDIA | **Controllers acessam models diretamente** e carregam tudo (`Licitacao::all()`, `ItemCatalogo::all()`, `->get()` sem paginação). | `PropostasController.php:19, 25, 86` | §3.1, §66 | Mover para services; paginar. | M |
| M3 | MÉDIA | **Observabilidade mínima:** só `/up` padrão do Laravel; sem `/saude` com checks, sem `request_id`/`empresa_id` nos logs. O comando `licitacoes:alertar-prazos` **não está agendado** em `routes/console.php` e o cron do scheduler não está no deploy. | `bootstrap/app.php:11` · `routes/console.php` · `.cpanel.yml` | §58–61 | Agendar; criar `/saude`; log com contexto. | M |
| F1 | MÉDIA | **CDN sem versão fixa e sem SRI:** `sortablejs@latest` e `chart.js` sem versão, via jsDelivr. | `crm/index.blade.php:198` · `painel/index.blade.php:456` | §100 | Instalar via npm e empacotar pelo Vite. | P |
| F2 | BAIXA | **Estilos/scripts inline:** 4 views com `<script>` inline (crm, painel, documentos, radar/show), 2 com `<style>` (crm, print) e 18 `style=` (13 em `print`, aceitável). | `grep` em `resources/views` | §8 | Mover para `resources/js` e `resources/css`. | M |
| K1 | BAIXA | **Testes dependentes de rede e com `dump()`:** `DebugRouteTest` chama o PNCP real; há também `RadarServiceRealIntegrationTest`. `PncpIntegrationTest` usa `Http::fake` corretamente. | `tests/Feature/DebugRouteTest.php:14-17` | §73 | Trocar por fakes; remover o teste de debug. | P |
| K2 | BAIXA | **Higiene da raiz:** `debug_pncp.php`, `debug_service.php`, `debug_zip.php`, `test_mysql.php` (conecta como `root` sem senha), `composer.phar`, `php.ini` e `database.sqlite` na raiz; `.cpanel.yml` copia `*` (inclui `node_modules`, esses scripts e o `.sqlite`) para a pasta de deploy. Fora de `public/`, então sem exposição direta. | listagem da raiz · `.cpanel.yml` | §100 | Remover/ignorar. | P |
| P1 | MÉDIA | **Documentação contraditória:** README diz PHP 8.4, o AUDIT_REPORT diz 8.3, `composer.json` exige `^8.2`; AUDIT_REPORT afirma segurança que não se sustenta (C1, A1, A4). | `README.md` · `AUDIT_REPORT.md` · `composer.json` | §97 | Substituir pelo relatório atual. | P |

### Desvios estruturais em relação ao documento mestre (não são "bugs")

| Documento | Código atual |
|---|---|
| Laravel 13 / PHP 8.5 | Laravel 12.49 / PHP 8.3 (`composer.json` `^8.2`) |
| PostgreSQL 18 + JSONB | MySQL |
| Redis + Horizon + filas separadas | Fila, cache e sessão em `database` |
| OpenSearch, R2, Cloudflare | Nenhum; disco local |
| Docker Compose | cPanel (`.cpanel.yml`) |
| `app/Modules/*` | `app/Services/*` plano |
| GitHub Actions | Nenhum workflow encontrado |
| Git `main`/`develop`, SemVer, `VERSION` | Branch `master`; sem `VERSION`; CHANGELOG só com "[Não Lançado]" |

---

## 4. Conformidades (preservar)

- Camada de serviço com `DB::transaction` nos fluxos de proposta, documento, catálogo, financeiro (`PropostaService.php`, `DocumentoService.php`, `CatalogoService.php`, `FinanceiroService.php`).
- `EmpresaScope` + hook `creating` em `Licitacao`, `Proposta`, `Documento`, `Faturamento`, `ItemCatalogo`, `Radar`, `FinanceiroLicitacao`.
- Documentos de **proposta** em disco privado, com download via relação da proposta e teste de acesso não autorizado (`PropostasController.php:156-166`, `SecureDocumentTest.php:76-109`).
- FormRequests com validação de upload (tipo e 10 MB) em `StoreDocumentoRequest` e `ImportarArquivoRequest`.
- Sem `{!! !!}` nas views; sem `env()` fora de `config/`; sem `DB::raw` com entrada do usuário; `.env` fora do Git; `database.sqlite` ignorado.
- Frontend via `@vite`; rotas e interface em português.
- `PncpIntegrationTest` isola a API com `Http::fake`.

---

## 5. Não verificado (e por quê)

| Item | Motivo |
|---|---|
| Execução dos 62 testes, `pint`, `phpstan`, `route:list`, `migrate:status` | O shell do computador do usuário ainda estava baixando o ambiente Linux; `vendor/` não foi copiado para a análise. |
| `composer audit` | Bloqueado pelo proxy (403 em `repo.packagist.org`). O lockfile indica `laravel/framework v12.49.0`, `phpoffice/phpword 1.4.0`. |
| Histórico do Git (segredos em commits antigos) | Só foi possível ler o índice atual, não o histórico. Recomendo `git log -p -- .env*` ou `gitleaks`. |
| Conteúdo de `.env` e `.env.tmp` (APP_DEBUG, APP_ENV, SMTP, chaves) | Não lidos de propósito, por conterem segredos. **Confirme que produção está com `APP_DEBUG=false`** (o `.env.example` traz `true`). |
| Cron/SMTP/worker em produção | Fora do repositório. O `.env.example` usa `MAIL_MAILER=log`: sem SMTP real, os alertas não chegam. |
| `CalendarioService`, `PainelService`, `CalculadoraLucroService`, `PropostaDocGeneratorService`, `SendDailyNotifications`, demais views | Não lidos em detalhe. |
| Conteúdo completo dos 62 testes | Li só os nomes e 3 arquivos. |

---

## 6. Plano de correção priorizado

**Etapa 1 — antes de qualquer cliente real (1–2 dias)**
1. **C1** escopar exclusão de `PropostaDocumento` + teste.
2. **A1** remover `/debug-radar/{id}`.
3. **A2** remover `verify => false`.
4. **A3** apagar `ProductionUserSeeder`; **conferir e trocar** a senha se já foi usado.
5. **A4** mover certidões para disco privado e migrar os arquivos.
6. **E5/E6/K2** ajustar `.gitignore`, `npm audit fix`, limpar a raiz. Confirmar `APP_DEBUG=false`.

**Etapa 2 — integridade dos dados (3–5 dias)**
7. **D1** corrigir a chave de deduplicação (cuidado: exige migração dos `codigo_radar` existentes).
8. **B1/B2** timeout/retry, logs e busca diária em fila.
9. **E1/E2/E3/E4** Policies, escopo *fail-closed*, `throttle`, CNPJ válido, verificação de e-mail.

**Etapa 3 — decisão estratégica (depende do spike)**
10. **D2/B3/B4/M1** tabela global de contratações, Client/Adapter/DTO, payload bruto, baseline de migrations.
    Esses itens são a ponte entre este código e o documento mestre. Sugiro **não reescrever agora**: faça o spike de matching (ADR-004) e só então decida entre evoluir esta base (migrando para PostgreSQL/módulos) ou iniciar a base nova.

**Bloqueia a próxima fase:** C1, A1–A4 e D1.

## 7. Dívida técnica consolidada
Controllers com acesso direto a models (M2) · `RadarService` com múltiplas responsabilidades · scripts/estilos inline (F2) · migrations de "recreate" (M1) · testes com rede real (K1) · documentação desatualizada (P1) · ausência de CI, Docker, `/saude` e logs estruturados.
