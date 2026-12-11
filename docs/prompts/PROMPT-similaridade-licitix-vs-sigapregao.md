# PROMPT — Análise de Similaridade: Licitix × SIGA Pregão

> Projeto Licitix: `E:\Original\VibeCoding\Em Desenvolvimento\licitix.com.br`
> Concorrente: https://sigapregao.com.br
> Uso: abrir o Claude Code / Antigravity na pasta do Licitix e colar este prompt.
> Modo: **somente leitura** no código; o único arquivo gerado é o relatório.

---

## OBJETIVO
Medir o quanto o **Licitix** (conforme a Documentação Técnica Mestre v1.0.0 **e** o que já existe no código) se **sobrepõe** ao **SIGA Pregão**, onde **diverge**, e onde existe **espaço de diferenciação** — para orientar o escopo do MVP.

## REGRAS
1. **Evidência obrigatória.** Cada afirmação sobre o SIGA Pregão cita a URL/trecho público de onde veio. Cada afirmação sobre o Licitix cita `seção do documento` ou `arquivo:linha`.
2. **Só fontes públicas.** Site, páginas de planos, blog, FAQ, vídeos/textos públicos, páginas de app stores. Sem login, sem cadastro, sem contornar paywall, sem scraping agressivo.
3. **Não invente funcionalidades.** Se o site apenas sugere um recurso, classifique como `ALEGADO` (marketing) e não como `CONFIRMADO`.
4. **Diferencie** o que o Licitix **planeja** (documento) do que **já existe** (código).
5. Sem juízo jurídico sobre propriedade intelectual; foco em produto e posicionamento.
6. Responda em pt-BR.

## PONTO DE PARTIDA (já observado na home do SIGA Pregão — reconfirmar)
Descrição do próprio site: "Software para Licitações com IA e Robô de Lances"; alega +3.000 empresas. Recursos citados: buscas personalizadas em portais com alertas diários; funil de vendas e checklists; análise de mercado, busca de fornecedores por IA e histórico de concorrentes; perguntas ao edital com IA (limite diário por plano); **robô de lances** para dispensas e pregões eletrônicos com monitoramento da disputa; modelos jurídicos (impugnação, esclarecimento, recurso); monitor de chat do pregoeiro com alertas; "Pagômetro" (capacidade de pagamento do órgão); integração com Comprasnet/BLL; conectores com ChatGPT/Claude/Gemini; app mobile; planos de ~R$ 397 a ~R$ 4.997/mês (promoção). A home **não** descreve comparação de itens/pregões por similaridade.

## ETAPAS

### 1. Levantamento do SIGA Pregão
Navegar o site público e montar o inventário completo de funcionalidades, planos, limites, público-alvo, integrações, canais de suporte e prova social. Registrar data da coleta. Classificar cada item: `CONFIRMADO` (descrito de forma concreta) · `ALEGADO` (só marketing) · `NÃO ENCONTRADO`.

### 2. Levantamento do Licitix
Do documento mestre (§1, §22–31, §85, §106) e do código: lista de funcionalidades **planejadas** e **implementadas** (status: `inexistente` / `esqueleto` / `parcial` / `completo`).

### 3. Matriz de similaridade
Tabela por capacidade, com colunas:
`Capacidade | SIGA Pregão (status+fonte) | Licitix planejado | Licitix implementado | Similaridade | Observação`
Capacidades mínimas a cobrir: busca/captação de oportunidades · alertas · funil/CRM · checklists de documentos · análise de preços · histórico de concorrentes · busca de fornecedores · análise/Q&A de edital com IA · robô de lances · monitor de chat do pregoeiro · modelos jurídicos · análise de órgão (ex.: Pagômetro) · integração com portais (Comprasnet, BLL, PNCP, Compras.gov.br) · catálogo/matching produto↔item · SICX · multiusuário/multiempresa · app mobile · planos/limites de IA · API/conectores de IA.
Escala de **Similaridade**: `ALTA` (mesma função, mesmo valor) · `PARCIAL` (função parecida, abordagem diferente) · `NENHUMA` · `SÓ SIGA` · `SÓ LICITIX`.

### 4. Índice de sobreposição
Calcular, com a fórmula explícita no relatório:
- % das capacidades do SIGA cobertas (planejadas) pelo Licitix;
- % cobertas (já implementadas);
- % de capacidades exclusivas do Licitix.
Mostrar a conta; não arredondar para impressionar.

### 5. Diferenciação e risco
- **Onde o Licitix já se diferencia pelo desenho**: matching por CATMAT/CATSER, inteligência de preços com percentis, score de competitividade (como indicador, nunca garantia), SICX-ready, multitenancy, auditoria/LGPD. Para cada um: o SIGA Pregão entrega algo equivalente? (evidência)
- **Onde o SIGA Pregão está claramente à frente** (ex.: robô de lances, monitor de chat, modelos jurídicos, base instalada).
- **Capacidades que o SIGA tem e o documento do Licitix não prevê** — decidir caso a caso: copiar, ignorar, ou superar.
- **Riscos**: robô de lances implica risco regulatório/operacional (regras de cada portal, responsabilidade do licitante); avaliar antes de qualquer decisão, sem recomendar implementação automática.

### 5.1 Posicionamento e preço
Comparar proposta de valor, público (MEI/ME/EPP vs. empresa estruturada), estrutura de planos e limites (ex.: perguntas de IA/dia). Sugerir faixa de posicionamento para o Licitix com **premissas explícitas** — sem tratar preço do concorrente como verdade de mercado (é preço promocional).

### 6. Recomendação para o MVP
Com base no ADR de resequenciamento (núcleo mínimo validável): quais capacidades entram no MVP para **competir onde o SIGA é fraco ou silencioso** (comparação/matching e inteligência de preços) e quais ficam fora de escopo por enquanto. Máx. 10 itens, ordenados, cada um com justificativa em 1 linha.

## FORMATO DA SAÍDA
Gerar `docs/estrategia/SIMILARIDADE-LICITIX-vs-SIGAPREGAO-AAAA-MM-DD.md` com:
1. Resumo executivo (≤ 10 linhas) + conclusão: o Licitix é **concorrente direto**, **adjacente** ou **complementar**?
2. Matriz de similaridade.
3. Índice de sobreposição (com a conta).
4. Diferenciais reais × alegados.
5. Riscos.
6. Recomendação de escopo do MVP.
7. **Fontes** (URL + data de acesso) e lista do que **não foi possível verificar**.

## CRITÉRIO DE PARADA
Se o site bloquear acesso ou exigir login para informação essencial, registre como `NÃO VERIFICADO` e prossiga com o que é público. Não tente contornar.
