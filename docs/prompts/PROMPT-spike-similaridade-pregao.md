# PROMPT — Spike de Similaridade de Pregão (Matching Produto ↔ Item)

> Uso: colar no Claude Code / Antigravity em um diretório **separado** do projeto principal (ex.: `spikes/matching/`).
> Referência: ADR-004. Código **descartável**: não segue o padrão de módulos, sem RBAC, sem multitenancy.

---

## OBJETIVO
Responder com dados reais, em poucos dias: **dado um produto cadastrado por um fornecedor, conseguimos encontrar itens de pregão equivalentes no PNCP com qualidade suficiente para virar o "Radar de Oportunidades"?**

Resultado esperado: uma decisão **GO / AJUSTAR / NO-GO** baseada em métricas, não em impressão.

## REGRAS
1. **Não assuma formato de API.** Antes de codar o coletor, leia a documentação oficial atual do PNCP (Consulta de contratações/itens) e confirme endpoints, parâmetros, paginação, limites de requisição e campos reais. Registre o que confirmou em `NOTAS-API.md`.
2. Respeite rate limit, use cache em disco e backoff. Não sobrecarregue a API pública.
3. Preserve o payload bruto em disco (JSON) — reprodutibilidade.
4. **Nada de IA gerando número.** Similaridade vem de algoritmo determinístico; LLM só pode ser testado como etapa opcional de re-ranking/explicação (Fase C) e medido à parte.
5. Não invente dados. Se faltar campo, registre a ausência.
6. Responda em pt-BR; código e comandos em inglês.
7. Stack livre para o spike, desde que simples: **Python + PostgreSQL (`pg_trgm`, FTS `portuguese`) + `rapidfuzz` + `scikit-learn`**. Sem OpenSearch nesta etapa (ADR-002: adiável).

## ESTRUTURA
```
spikes/matching/
├── NOTAS-API.md
├── coleta/          # coletor PNCP + cache bruto
├── dados/           # brutos (json) e amostras
├── normalizacao/    # limpeza e extração de atributos
├── matching/        # algoritmos candidatos
├── avaliacao/       # gabarito + métricas
├── relatorio/       # saída final
└── README.md
```

## FASE A — Dados (meio dia)
1. Coletar uma amostra **real e recente** de pregões (modalidade pregão eletrônico) com seus **itens** (descrição, quantidade, unidade, valor estimado, CATMAT/CATSER quando houver, UF, órgão, situação, datas).
2. Alvo: ≥ 5.000 itens de **3 a 5 categorias** distintas (sugestão: TI/notebooks, material de escritório, medicamentos/saúde, limpeza, alimentos). Diversidade importa mais que volume.
3. Perfil dos dados em `relatorio/perfil-dados.md`: % de itens com CATMAT, tamanho médio da descrição, ruído (caixa alta, abreviações, códigos), duplicidade, itens genéricos ("conforme edital").
4. Montar **5 perfis de fornecedor fictícios** (≥ 10 produtos cada, descrições como um fornecedor real escreveria — curtas, informais, com marca/modelo/especificação).

## FASE B — Matching (1–2 dias)
Implementar e comparar, **do mais simples ao mais complexo**, sempre medindo contra o gabarito:

| # | Abordagem | Observação |
|---|-----------|-----------|
| B0 | Baseline: FTS Postgres `portuguese` | piso de comparação |
| B1 | `pg_trgm` (similarity / word_similarity) | tolera erro de digitação |
| B2 | TF-IDF (n-gramas de palavras/caracteres) + cosseno | `scikit-learn` |
| B3 | Normalização forte + extração de atributos (marca, modelo, capacidade, unidade, cor) + comparação estruturada | **provável vencedor para produtos técnicos** |
| B4 | Filtro por CATMAT/CATSER (quando disponível) + ranking dentro da classe | testa o valor da classificação |
| B5 | Combinação ponderada (B2 + B3 + B4) | pesos ajustados no conjunto de validação |

**Normalização** (aplicar de forma consistente, em módulo único): minúsculas, remoção de acentos, expansão de abreviações comuns, padronização de unidades (GB/gb/giga, ml/mL, kg/g), remoção de stopwords de edital ("conforme", "tipo", "similar"), tratamento de números.

**Regras de negócio mínimas**: itens com especificação conflitante (ex.: 8 GB vs 16 GB) devem ser **penalizados/rejeitados**, não só ter score reduzido. Registrar quando a regra muda o resultado.

## FASE C — Opcional: re-ranking assistido por LLM
Só após B concluída. Usar LLM **apenas** para reordenar/explicar os top-K candidatos já produzidos por algoritmo (ADR-003). Medir ganho vs B5 e custo/latência por consulta. Se o ganho for pequeno, descartar.

## FASE D — Avaliação (peça central)
1. **Gabarito manual**: para cada produto dos perfis fictícios, rotular os top-20 candidatos de cada método como `equivalente` / `parcial` / `não`. Registrar o critério de rotulação em `avaliacao/CRITERIOS.md` (o que é "equivalente"? mesma especificação mínima?). Peça revisão humana do gabarito antes de calcular métricas.
2. **Métricas** por abordagem e por categoria: Precision@1, Precision@5, Recall@20, MRR, nDCG@10, taxa de "falso positivo grave" (especificação incompatível no top-5).
3. **Calibração do "%" exibido ao usuário**: o documento promete "Compatibilidade: 94%". Verificar se o score se correlaciona com acerto real (tabela score × taxa de acerto por faixa). Se não calibrar, o percentual **não pode** ser exibido como probabilidade — apenas como faixa (alta/média/baixa).
4. **Casos de falha**: listar os 20 piores erros com análise de causa (descrição genérica, abreviação, unidade, marca ausente, sinônimo).
5. Medir desempenho: tempo de consulta e consumo para o volume da amostra, e extrapolar com cautela para o volume nacional (indicar que é extrapolação).

## CRITÉRIOS DE DECISÃO (ajustáveis, definir ANTES de rodar)
Proposta inicial — o usuário valida:
- **GO**: Precision@5 ≥ 0,75 e falso positivo grave ≤ 10% na maioria das categorias, com método determinístico.
- **AJUSTAR**: Precision@5 entre 0,55 e 0,75, ou bom em algumas categorias e fraco em outras → definir quais categorias entram no MVP.
- **NO-GO**: abaixo disso → rever o produto (ex.: depender mais de CATMAT, curadoria assistida, foco em nichos) antes da Fase 0.

## ENTREGÁVEIS
1. `relatorio/RELATORIO-SPIKE.md`:
   - Resumo (decisão GO/AJUSTAR/NO-GO + 5 linhas de justificativa).
   - Tabela comparativa B0–B5 (+ C se feita) por métrica e categoria.
   - Calibração do score.
   - Principais falhas e causas.
   - Recomendação técnica para a Fase 2 (qual abordagem, o que levar para o módulo `Catalogo`/`Radar`, o que descartar).
   - Riscos de dados/API descobertos (rate limit, campos ausentes, qualidade do CATMAT).
   - Estimativa de esforço para produzir a versão modular definitiva.
2. Código reproduzível (`README.md` com passo a passo: coleta → normalização → matching → avaliação).
3. `NOTAS-API.md` com o que foi **confirmado** na documentação oficial do PNCP.

## FORA DE ESCOPO
Autenticação, multitenancy, interface, OpenSearch, integração SICX, Dispensas, Compras.gov.br, alertas, IA generativa em produção.

## CRITÉRIO DE PARADA
Se a coleta da Fase A não obtiver dados suficientes (API instável, campos ausentes, limites restritivos), **pare e reporte** com evidências — isso por si só é achado relevante para o desenho do `PncpAdapter`.
