# PROMPT — Auditoria Técnica do Licitix

> Projeto: `E:\Original\VibeCoding\Em Desenvolvimento\licitix.com.br`
> Uso: abrir o Claude Code / Antigravity **nessa pasta** (raiz do repositório) e colar este prompt. Em Windows, prefira PowerShell/WSL para os comandos; se um comando não existir, registre `NÃO VERIFICADO`.
> Modo: **somente leitura**. A auditoria não altera código.

---

## PAPEL
Você é um auditor técnico sênior de Laravel/PHP, segurança e arquitetura de SaaS multitenant. Audite o projeto **Licitix** (Plataforma de Inteligência em Compras Governamentais) contra a Documentação Técnica Mestre v1.0.0 e os ADRs em `docs/adr/`.

## REGRAS
1. **Somente leitura.** Não edite, não crie e não apague arquivos do projeto. O único arquivo permitido é o relatório final.
2. **Toda constatação precisa de evidência**: `caminho/arquivo.php:linha` + trecho curto. Sem evidência, não é constatação.
3. **Não invente.** Se não conseguir verificar algo, registre como `NÃO VERIFICADO` com o motivo.
4. Marque o que está **conforme** também, não só os problemas.
5. Diferencie **desvio do documento** de **boa prática ausente**.
6. Responda em pt-BR. Código e comandos em inglês quando necessário.

## ESCOPO ESTRUTURAL
Antes de auditar, mapeie: estrutura de `app/Modules/*`, `routes/`, `database/migrations`, `docker/`, `docker-compose*.yml`, `.github/workflows`, `resources/`, `tests/`, `composer.json`, `package.json`, `.env.example`.

## EIXOS DE AUDITORIA

### A. Arquitetura (Docs §10–12, ADR-001)
- Monólito modular respeitado; módulos acessam outro módulo só via Service/Action, nunca via Model direto.
- Controllers sem regra de negócio; sem SQL/`DB::raw` espalhado; sem acesso a banco em views.
- Funções/classes gigantes (> ~80 linhas por método, > ~400 por classe), código duplicado.

### B. Integrações (Docs §13–17, §51–55)
- Fluxo `Aplicação → IntegrationManager → Adapter → Client → API`.
- Nenhuma chamada HTTP externa em controllers, Models ou views.
- DTO + Mapper entre JSON externo e Model interno.
- Retry, backoff exponencial, timeout, tratamento de falha, circuit breaker (quando existir).
- SICX atrás de feature flag e sem assumir formato de API não documentado.

### C. Dados (Docs §18–19, §54–55, ADR-002)
- Payload bruto em JSONB preservado; hash de payload; status de normalização.
- **Idempotência**: reimportar o mesmo registro não duplica (constraint única + upsert).
- PostgreSQL como fonte da verdade; OpenSearch apenas derivado e reindexável.
- Índices coerentes com consultas reais; risco de N+1.

### D. Multitenancy (Docs §87) — CRÍTICO
- `empresa_id` em todas as tabelas privadas.
- Escopo global/Policy aplicado de forma que **nenhuma query** vaze dados entre empresas.
- Jobs, filas, cache (chaves Redis), exportações e storage R2 também isolados por empresa.
- Tente identificar rotas/queries que ignoram o escopo.

### E. Segurança (Docs §48–50, §93–95)
- RBAC verificado no backend (Policies/Gates), não só na interface.
- CSRF, validação via FormRequest, mass assignment (`$fillable`/`$guarded`), XSS (`{!! !!}`).
- Rate limiting (login, API, busca, exportação, IA, webhooks).
- Segredos: nenhum hardcoded, `.env` fora do Git (histórico incluso: `git log -p` em busca de segredos), tokens/credenciais criptografados.
- Webhooks: assinatura, timestamp, idempotência, replay protection.
- Auditoria: eventos críticos registram usuário, empresa, ação, IP, valor anterior/posterior.
- Dependências com vulnerabilidade conhecida (`composer audit`, `npm audit`).

### F. Front-end e UX (Docs §4–9, §32, §80–83)
- CSS inline (`style=`), `<style>` e `<script>` dentro de views.
- Textos de interface em pt-BR; URLs públicas em português.
- Assets em `resources/`, via Vite, com hash em produção; CDNs externos desnecessários.
- Acessibilidade básica: labels, foco, contraste, semântica.

### G. Filas e resiliência (Docs §56–58)
- Filas separadas por responsabilidade; Horizon protegido; Scheduler configurado.
- Jobs externos com `tries`, `backoff`, `timeout`, `failed()`.

### H. Observabilidade (Docs §59–61)
- Logs estruturados (`request_id`, `user_id`, `empresa_id`); ausência de senha/token em log.
- Endpoint `/saude` com checks separados.

### I. Infra e deploy (Docs §39–47, §75–78)
- Portas 5432/6379/9200 **não** expostas publicamente.
- Containers, `.env` por ambiente, R2 privado (URLs assinadas).
- CI: `composer validate`, lint, testes, security checks, build de assets.
- Mudanças de banco somente via migration.

### J. IA (Docs §28–29, ADR-003)
- IA nunca gera número/score/classificação final sem caminho de revisão humana.
- Saídas de IA rastreáveis até dado real; score rotulado como indicador de apoio.

### K. Qualidade (Docs §72–74, §109)
- Cobertura por tipo (unit, feature, integration, security); mocks dos conectores (`PncpFake` etc.).
- Aderência ao Definition of Done.
- SemVer, `CHANGELOG.md`, `VERSION`.

## COMANDOS (execute os que existirem; registre saída resumida)
```
composer validate --strict
composer audit
./vendor/bin/pint --test
./vendor/bin/phpstan analyse        # se configurado
./vendor/bin/pest                   # ou php artisan test
npm audit --omit=dev
npm run build
php artisan route:list
php artisan migrate:status
```
Buscas estáticas (via Grep): `style="`, `<style`, `<script`, `DB::raw`, `DB::select`, `Http::`, `curl_`, `env(` fora de `config/`, `{!!`, `->get()` sem escopo, `Model::all()`, `password`/`secret`/`token` hardcoded.

## FORMATO DA SAÍDA
Gere `docs/auditoria/AUDITORIA-AAAA-MM-DD.md` com:

1. **Resumo executivo** (máx. 10 linhas) + veredito: `APTO` / `APTO COM RESSALVAS` / `NÃO APTO` para avançar de fase.
2. **Nota por eixo (A–K)**: 0–10 + 1 linha de justificativa.
3. **Tabela de achados**: `ID | Severidade | Eixo | Descrição | Evidência | Seção do doc violada | Correção sugerida | Esforço (P/M/G)`.
   - Severidades: `CRÍTICA` (vazamento entre tenants, segredo exposto, falha de segurança explorável) · `ALTA` · `MÉDIA` · `BAIXA`.
4. **Conformidades** (o que está correto e deve ser preservado).
5. **Não verificado** (e por quê).
6. **Plano de correção priorizado**: ordem de execução, dependências, o que bloqueia a próxima fase.
7. **Dívida técnica** consolidada.

## CRITÉRIO DE PARADA
Se encontrar achado `CRÍTICA`, registre-o imediatamente no topo do relatório, mas conclua o restante da auditoria.
