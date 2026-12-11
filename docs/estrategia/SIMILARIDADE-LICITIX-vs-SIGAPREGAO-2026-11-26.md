# Similaridade Licitix × SIGA Pregão

**Data da coleta e da análise:** 26/11/2026 · **Fonte do SIGA:** somente páginas públicas, sem login · **Fonte do Licitix:** Documentação Técnica Mestre v1.0.0 (seções citadas) + código em `E:\Original\VibeCoding\Em Desenvolvimento\licitix.com.br` (ver `docs/auditoria/AUDITORIA-2026-11-26.md`)

Legenda de evidência do SIGA: **CONFIRMADO** = descrito de forma concreta na página; **ALEGADO** = só marketing, sem detalhe; **NÃO ENCONTRADO** = ausente nas páginas lidas.

---

## 1. Resumo executivo

- O SIGA Pregão atende **o mesmo cliente e a mesma jornada** do Licitix (captar → acompanhar → disputar). É **concorrente direto** na captação e na gestão de oportunidades.
- A jornada do SIGA vai até a **disputa** (robô de lances no Comprasnet, monitor de chat, peças jurídicas). O Licitix **não prevê** nada disso.
- O Licitix planeja a camada de **inteligência de dados** (matching produto↔item por CATMAT/CATSER, preços com percentis, score). Aqui a sobreposição é **parcial**: o SIGA já mostra *Histórico de Compra* (preço unitário, marca, vencedor), *Análise de Mercado* e *Raio X* de concorrentes.
- **Único espaço claramente vago nas páginas lidas:** comparação/matching de **produto do fornecedor × item de pregão**. O SIGA não descreve isso (a página de análise exibe "Correspondências" e "Catálogo" sem explicar o que são, então **não dá para afirmar que não existe**).
- Cobertura do Licitix sobre as 15 capacidades do SIGA: **66,7% planejada**, **33,3% implementada** (apenas **6,7%** com função equivalente). Detalhe e conta na seção 3.
- O que o Licitix **já tem em código e o SIGA não mostra**: propostas, documentos de habilitação com validade, financeiro e calculadora de lucro (a página "Negócios" do SIGA diz não descrever documentos, propostas nem financeiro).
- **Recomendação:** não competir em disputa. Competir em matching + preços, com paridade mínima em captação, alertas e histórico. Antes, rodar o spike do ADR-004; se o matching não atingir qualidade, o diferencial desaparece.

**Conclusão:** concorrente **direto** no público e na jornada; **diferenciação planejada** em matching e inteligência de preços, ainda **não validada**.

---

## 2. Matriz de similaridade (15 capacidades do SIGA)

Escala: **ALTA** (mesma função e valor) · **PARCIAL** (função parecida, abordagem diferente) · **NENHUMA**.
"Planejado" = documento mestre. "Implementado" = código atual. A coluna *Similaridade* usa o **melhor** dos dois lados.

| # | Capacidade | SIGA Pregão (status + fonte) | Licitix planejado | Licitix implementado | Similaridade | Observação |
|---|---|---|---|---|---|---|
| 1 | Busca/captação de oportunidades | **CONFIRMADO**: filtros por data, UF, portal, modalidade, órgão, valor, modelo de disputa, exclusivo ME/EPP, nº do pregão [S3]. "Todos os portais" é **ALEGADO** (só PNCP e Comprasnet aparecem) | **ALTA** (§26, §105, §106 F1/F3) | **PARCIAL**: radar PNCP com filtros (`RadarService`, `PncpIntegration`); Compras.gov e Banco do Brasil são **stubs com dados falsos** (`rand()`) | ALTA | Licitix tem falhas que escondem erro e perdem licitações (achados B1, D1) |
| 2 | Alertas / "jornal" diário | **CONFIRMADO**: "Meus Jornais" com filtros salvos e envio às 07:00 [S3] | **ALTA** (§85, §106 F3) | **PARCIAL**: busca diária agendada; `licitacoes:alertar-prazos` existe mas **não está agendado**; e-mail em modo `log` | ALTA | Só prazos; não há alerta de "nova oportunidade" |
| 3 | Funil / quadro / agenda de negócios | **CONFIRMADO**: 5 etapas personalizáveis, quadro arrastável, agenda automática [S4] | **PARCIAL** (favoritos e monitoramentos, §106 F3; funil não é descrito) | **ALTA**: CRM kanban com arrastar (`CrmController`, `crm/index.blade.php`) | ALTA | Única capacidade com paridade **implementada** |
| 4 | Checklist de tarefas por licitação | **CONFIRMADO**: lista de tarefas com contador (ex.: 5/15) [S4] | **NENHUMA** | **PARCIAL**: documentos de habilitação e arquivos de proposta (`DocumentoService`, `PropostaService`); não há checklist de tarefas | PARCIAL | Existe só no código, não no documento mestre |
| 5 | Histórico de compras / preço unitário | **CONFIRMADO**: lista com órgão, nº do pregão, item, marca, preço unitário, quantidade e vencedor; busca por palavra-chave [S2] | **ALTA** (§24, §18–19) | **NENHUMA** | PARCIAL | O SIGA já entrega o essencial; falta ao Licitix série, percentis e CATMAT |
| 6 | Análise de mercado | **CONFIRMADO**: valor contratado no período, nº de UFs, órgãos e empresas [S2]. "Descubra se o mercado é lucrativo" é **ALEGADO** (sem métrica) | **PARCIAL** (§23 tendências; §24 recortes por região/categoria) | **NENHUMA** | PARCIAL | O SIGA diz usar "amostra estatística"; cobertura não verificada |
| 7 | Análise de concorrentes ("Raio X") | **CONFIRMADO** (snapshot de um período): participações, vitórias, derrotas, taxa de vitória, nichos [S2]. "Acompanhe o histórico" é **ALEGADO** | **ALTA** (§27) | **NENHUMA** | ALTA | Depende de dados de resultado do PNCP; viabilidade a confirmar no spike |
| 8 | Busca de fornecedores por IA | **CONFIRMADO** (exemplo): descrição → fornecedores com "Aderência" 94–96% [S2]; **método do % não informado** | **PARCIAL** (fornecedores como entidade, §23; direção oposta: o Licitix é para quem **vende**) | **NENHUMA** | PARCIAL | Mostra que o SIGA exibe % sem explicar como calcula |
| 9 | Perguntas ao edital com IA | **CONFIRMADO** nos planos: 12/dia (Basic), 200/dia (Infinity Plus, Ultra) [S1, S5]. A página de oportunidades **não** descreve IA | **ALTA** (§29, §106 F5) | **NENHUMA** | ALTA | Fase 5 do Licitix |
| 10 | Robô de lances | **CONFIRMADO** (descrição): "Máquina de Lances" no Comprasnet, modos Aberto e Aberto/Fechado [S6]. Citado em todos os planos [S5] | **NENHUMA** | **NENHUMA** | NENHUMA (só SIGA) | Ver riscos, seção 5 |
| 11 | Monitor de chat do pregoeiro | **ALEGADO** na home e nos planos ("novo") [S1, S5]; a página de Disputa **não menciona** [S6] | **NENHUMA** | **NENHUMA** | NENHUMA (só SIGA) | Não verificável |
| 12 | Modelos/peças jurídicas | **CONFIRMADO** nos planos ("banco de peças jurídicas") e na home (impugnação, esclarecimento, recurso) [S1, S5] | **NENHUMA** | **NENHUMA** | NENHUMA (só SIGA) | Conteúdo, não software |
| 13 | Análise de órgão ("Pagômetro") | **CONFIRMADO só como exemplo visual** (ex.: "~35 dias"); método **não explicado** [S3] | **PARCIAL** (§1 item 5, §23: comportamento de órgãos compradores; não cobre prazo de pagamento) | **NENHUMA** | PARCIAL | Dado de pagamento exige fonte além do PNCP (a confirmar) |
| 14 | Integração com portais | **CONFIRMADO**: Comprasnet citado; BLL, BB e Caixa listados nos planos [S5]. Profundidade **não verificada** | **PARCIAL** (§105: PNCP, Compras.gov.br, SICX; sem BLL/BB/Caixa) | **PARCIAL**: PNCP real; demais são stubs | PARCIAL | Fontes diferentes; SIGA foca em portais de **disputa** |
| 15 | Conectores ChatGPT/Claude/Gemini | **CONFIRMADO** nos planos (todos) [S5]; funcionamento **não verificado** | **NENHUMA** (§33 prevê API interna, não conectores) | **NENHUMA** | NENHUMA (só SIGA) | Barato de copiar se houver API (§33, §96) |

### Capacidades do Licitix que o SIGA **não mostra** (fora das 15)

| # | Capacidade | Licitix planejado | Licitix implementado | SIGA (evidência) |
|---|---|---|---|---|
| L1 | Matching produto do fornecedor ↔ item de pregão, por CATMAT/CATSER (§21, §22) | ALTA | NENHUMA (existe catálogo, não o matching) | **NÃO ENCONTRADO** na home nem em análise [S1, S2]; "Correspondências 3.301.525" e "Catálogo 2.969.531" aparecem **sem explicação** → **NÃO VERIFICADO** |
| L2 | Score de competitividade 0–100 como indicador (§25) | ALTA | NENHUMA | **NÃO ENCONTRADO** |
| L3 | SICX-ready com feature flag (§15, §16, §89, §90) | ALTA | NENHUMA | **NÃO ENCONTRADO** |
| L4 | Propostas e documentos de habilitação com validade | não descrito | **parcial** (`PropostaService`, `DocumentoService`) | Página "Negócios": "não descreve documentos, propostas ou financeiro" [S4] |
| L5 | Financeiro/faturamento e calculadora de lucro | não descrito | **parcial** (`FinanceiroService`, `CalculadoraLucroService`; este último não foi lido em detalhe) | idem [S4] |
| L6 | Catálogo próprio do fornecedor | ALTA (§21, §106 F2) | **parcial** (`CatalogoService`, `ItemCatalogo`) | **NÃO VERIFICADO** (ver "Catálogo" acima) |
| L7 | Multitenancy, RBAC, auditoria e LGPD (§48–50, §87, §92) | ALTA | **parcial** (`EmpresaScope`; sem RBAC; ver achados E1, E2) | nº de usuários **não informado** [S5]; resto **NÃO ENCONTRADO** |

---

## 3. Índice de sobreposição

**Universo A** = 15 capacidades do SIGA (matriz acima).
**Universo B** = A + 7 capacidades L1–L7 = 22.

Regras de contagem (definidas antes de somar):
- *Coberta (planejada)* = planejado ALTA ou PARCIAL.
- *Coberta (implementada)* = implementado ALTA ou PARCIAL.
- *Equivalente* = ALTA no lado indicado.
- Peso alternativo: ALTA = 1, PARCIAL = 0,5, NENHUMA = 0.

| Índice | Fórmula | Conta | Resultado |
|---|---|---|---|
| I1 Cobertura planejada | capacidades A com planejado ALTA/PARCIAL ÷ 15 | ALTA: #1, 2, 5, 7, 9 = 5 · PARCIAL: #3, 6, 8, 13, 14 = 5 → 10 ÷ 15 | **66,7%** |
| I1p Planejada ponderada | (5×1 + 5×0,5) ÷ 15 | 7,5 ÷ 15 | **50,0%** |
| I2 Cobertura implementada | capacidades A com implementado ALTA/PARCIAL ÷ 15 | ALTA: #3 = 1 · PARCIAL: #1, 2, 4, 14 = 4 → 5 ÷ 15 | **33,3%** |
| I2e Implementada equivalente | implementado ALTA ÷ 15 | 1 ÷ 15 | **6,7%** |
| I2p Implementada ponderada | (1×1 + 4×0,5) ÷ 15 | 3,0 ÷ 15 | **20,0%** |
| I3 União (planejada ou implementada) | A cobertas por qualquer lado ÷ 15 | 10 + #4 (só implementada) = 11 ÷ 15 | **73,3%** |
| I4 Sem cobertura nenhuma | #10, 11, 12, 15 | 4 ÷ 15 | **26,7%** |
| I5 Exclusivas do Licitix | L1–L7 ÷ universo B | 7 ÷ 22 | **31,8%** |

**Leitura honesta:** o **desenho** do Licitix cobre dois terços do que o SIGA mostra, mas o **código** só entrega 1 capacidade equivalente. O documento mestre é maior que o produto existente.

Limites do cálculo: a classificação PARCIAL/ALTA é **julgamento meu**, baseado em páginas de marketing; com outra rubrica os números mudam. Uma capacidade L (ex.: L4) pode ser contada como "só Licitix" apenas porque a página do SIGA **não a descreve**; o produto real pode tê-la.

---

## 4. Diferenciais reais × alegados

| Diferencial do Licitix | O SIGA entrega equivalente? | Status |
|---|---|---|
| **Matching produto↔item (CATMAT/CATSER)** | Não descrito. "Correspondências" e "Catálogo" aparecem sem explicação [S2]. Busca de fornecedor tem "Aderência %" sem método [S2] | **Potencial, não provado.** Depende do spike ADR-004 |
| **Inteligência de preços com percentis, séries e recortes** | **Parcial.** Há histórico item a item (preço unitário, marca, vencedor) [S2]; percentis e série **não descritos** | **Real só se** ficar acima do histórico simples (mediana, percentis, n amostral, recortes por CATMAT/UF/órgão) |
| **Score de competitividade** | Não encontrado | **Alegado** hoje (nada implementado); só vale se for calibrado e tratado como indicador (ADR-003) |
| **SICX-ready** | Não encontrado | **Alegado.** Fase 6 do documento; depende de integração oficial homologada |
| **Multitenancy + RBAC + auditoria/LGPD** | Não verificável (nº de usuários não informado) | **Alegado.** Hoje com falhas (C1, A1, E1, E2) |
| **Propostas, documentos de habilitação, financeiro** | A página de Negócios diz não descrever [S4] | **Real em código**, parcial; **não está no documento mestre** |
| **"Compatibilidade 94%" (§26)** | O SIGA também exibe % sem método [S2] | **Só diferencia se calibrado.** O ADR-004 já exige tabela score × acerto |

**Onde o SIGA está claramente à frente:** disputa (robô de lances, chat), peças jurídicas, perguntas ao edital com IA, conectores de IA, app mobile, base instalada alegada (+3.000 empresas, **ALEGADO**) e cursos/bônus.

**O que o SIGA tem e o documento do Licitix não prevê — decisão por item:**

| Item | Decisão sugerida | Motivo |
|---|---|---|
| Robô de lances | **Ignorar por ora** | Risco regulatório e operacional (seção 5); não é o diferencial |
| Monitor de chat do pregoeiro | **Ignorar** | Depende de acesso ao portal de disputa; não verificado |
| Peças jurídicas | **Ignorar** (ou parceria) | Conteúdo jurídico, não software |
| Conectores ChatGPT/Claude/Gemini | **Copiar depois** | Barato se a API interna (§33) existir e estiver segura |
| Pagômetro | **Avaliar** | Valioso, mas a fonte de dado de pagamento é desconhecida |
| App mobile | **Adiar** | O documento já prevê dashboard adaptativo (§83) |

---

## 5. Riscos

1. **Robô de lances.** Automatizar lances em portais públicos envolve regras de cada portal e responsabilidade do licitante. A única fonte verificada aqui é histórica: em 2011 o Serpro divulgou bloqueio técnico de robôs no Comprasnet [S7]. **Não verifiquei** a regra atual do Comprasnet nem a legislação vigente; **não recomendo implementar** sem parecer jurídico e sem ler os termos de cada portal. Se o SIGA oferece o recurso (ALEGADO/CONFIRMADO na descrição), isso **não prova** que seja irrestrito.
2. **Premissa invertida sobre preços.** A hipótese inicial era que o SIGA seria "silencioso" em inteligência de preços. **Não é:** ele mostra histórico de compra e Raio X [S2]. Só a **comparação por similaridade** continua em aberto.
3. **O diferencial depende do spike.** Sem Precision@5 ≥ 0,75 (critério proposto no ADR-004), a proposta "Compatibilidade 94%" não se sustenta.
4. **Dívida do código existente.** Há achados bloqueantes (C1, A1–A4) e a deduplicação de licitações é incorreta (D1). Lançar o radar nesse estado pode **perder licitações em silêncio** e expor dados entre clientes.
5. **Dados abertos.** Raio X e Pagômetro exigem dados de resultado/pagamento. Não confirmei o que o PNCP expõe; é tarefa do spike.
6. **Comparação com site de marketing.** O SIGA pode ter recursos além do que descreve (ou menos). Qualquer decisão de preço ou posicionamento deve ser revista após **trial real** ou conversa com clientes.

---

## 5.1 Posicionamento e preço

**Dados do SIGA (promoção "Black November", 26/11/2026) [S5]:**

| Plano | Preço mostrado | IA de edital |
|---|---|---|
| Basic | R$ 397/mês | 12/dia |
| Infinity Plus | 12x R$ 194,58 **ou** R$ 1.997 à vista (de R$ 2.800) | 200/dia |
| Ultra | 12x R$ 486,93 **ou** R$ 4.997 à vista (de R$ 6.000) | 200/dia |

Correção: a descrição inicial falava em "R$ 397 a R$ 4.997/mês". **Só o Basic é mensal.** Os outros dois aparecem em parcelas/à vista; a recorrência após 12 meses **não está informada**. Todos os recursos listados são iguais entre os planos; muda o limite de IA e os bônus.

**Público do SIGA [S1]:** MEI, ME/EPP, autônomos, servidores e desempregados (perfis de cadastro), além de grandes empresas com muitas disputas.

**Posicionamento sugerido ao Licitix (premissas, não fatos):**
- **P1:** o cliente-alvo inicial é o **fornecedor de produtos** (revendedor/distribuidor) que cadastra catálogo e quer saber **onde vender e a que preço**, não quem disputa lances.
- **P2:** o preço do SIGA é promocional e não é referência de mercado; **não calibrar o preço do Licitix pelo SIGA** antes de entrevistar clientes.
- **P3:** como o SIGA tem plano de entrada a R$ 397/mês, um plano básico acima disso precisa justificar-se por **economia comprovada** (ex.: itens compatíveis encontrados, preço de referência). Sem essa prova, entrar abaixo ou no mesmo nível é mais seguro.
- **P4:** limitar IA por plano (como o SIGA) é coerente com §88 (limites por usuários, produtos, alertas, buscas, IA).

**Faixa sugerida:** não definir número agora. Definir após o spike e 5–10 entrevistas, medindo disposição a pagar por "item compatível encontrado" e por "preço de referência". Posição: **inteligência de preços e compatibilidade de itens**, com **gestão de proposta/documentos** como retenção; **sem disputa automática**.

---

## 6. Recomendação de escopo do MVP (≤ 10, em ordem)

1. **Spike de matching (ADR-004)**: decide GO / AJUSTAR / NO-GO antes de qualquer investimento.
2. **Corrigir bloqueantes de segurança** (C1, A1–A4 da auditoria): sem isso não há cliente real.
3. **Base global de contratações/itens do PNCP** com payload bruto, hash e chave de deduplicação correta (D1, D2, B4).
4. **Matching produto↔item** com faixa **alta/média/baixa** (percentual só se calibrado) e rejeição de especificação conflitante (ADR-004).
5. **Inteligência de preços** por CATMAT/UF/órgão: mediana, percentis, n amostral e fonte visíveis (§24).
6. **Histórico de compra por item** (preço unitário, marca, vencedor): paridade mínima com o SIGA [S2].
7. **Alertas de nova oportunidade compatível** (e-mail), com agendamento e fila (B2, M3).
8. **Concorrentes básico** (participações, vitórias, taxa por CNPJ), **só se** o spike confirmar dados suficientes.
9. **Preservar** CRM/funil, propostas e documentos (já em código), sem novas funcionalidades até corrigir A4 e E1.
10. **RBAC e isolamento multitenant fail-closed** (E1, E2) como base do plano comercial (§88).

**Fora do MVP:** robô de lances, monitor de chat, peças jurídicas, conectores de IA, perguntas ao edital com IA (Fase 5, mas **paridade esperada pelo mercado**: reavaliar após o MVP), score de competitividade (depende de 4 e 5), Pagômetro, SICX (Fase 6), app mobile, planos com limites (§88, modelar mas não cobrar ainda).

---

## 7. Fontes (acesso em 26/11/2026)

- [S1] Home e planos, SIGA Pregão: https://www.sigapregao.com.br
- [S2] Módulo Análise: https://www.sigapregao.com.br/modulos/analise/
- [S3] Módulo Oportunidades: https://www.sigapregao.com.br/modulos/oportunidade/
- [S4] Módulo Negócios: https://www.sigapregao.com.br/modulos/negocios/
- [S5] Planos Basic, Infinity Plus e Ultra (lidos pela home): https://www.sigapregao.com.br/planos/basic/?plano=BASIC · https://www.sigapregao.com.br/planos/infinity-plus/?plano=INFINITY%20PLUS · https://www.sigapregao.com.br/planos/ultra/?plano=ULTRA
- [S6] Módulo Disputa: https://www.sigapregao.com.br/p/disputa/
- [S7] Serpro, "Serpro habilita bloqueio de robôs em pregões" (10/02/2011): https://serpro.gov.br/menu/noticias/noticias-antigas/serpro-habilita-bloqueio-de-robos-em-pregoes
- Licitix: `docs` do projeto, Documentação Técnica Mestre v1.0.0 (§1, §15–16, §21–29, §33, §48–50, §83–90, §105–106) e arquivos citados na auditoria.

Obs.: as páginas foram lidas por ferramenta de extração de texto (resumos gerados sobre cada página), não por navegação visual.

## 8. Não foi possível verificar

- Páginas **não lidas**: `/aplicativo/` (app mobile), `/depoimentos/`, `/blog/`, `/sobre-nos/`, `/p/desclassifique-a-concorrencia/`, `/p/automatiza-suas-disputas/`, páginas individuais de plano, e os termos de uso. Logo: **app mobile, prova social e detalhes do robô de lances não foram verificados.**
- Qualquer funcionalidade **atrás de login** (`app.sigapregao.com.br`): comportamento real, qualidade dos dados, cobertura, método do "Aderência %", "Correspondências", "Catálogo" e "Pagômetro".
- Se o SIGA faz matching por similaridade internamente (apenas **não descrito**).
- Base instalada (+3.000 empresas) e avaliações: **ALEGADO**.
- Número de usuários por plano e recorrência de Infinity Plus e Ultra após 12 meses.
- Regras **atuais** do Comprasnet e de outros portais sobre robôs; legislação aplicável (o único dado é a notícia de 2011).
- Plano de preços fora da promoção "Black November".
- Dados de resultado/pagamento disponíveis no PNCP (necessários para itens 7, 8 e 13 da matriz).
- Pesquisas de terceiros (comparadores de software) apareceram na busca, **mas não foram usadas**.
