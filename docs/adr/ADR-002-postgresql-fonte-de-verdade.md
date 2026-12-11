# ADR-002: PostgreSQL como Fonte Única da Verdade; OpenSearch como Índice Derivado

**Status:** Aceito

## Contexto
A plataforma precisa de busca textual/aproximada para matching de
produtos, e de armazenamento transacional confiável para dados
regulatórios sensíveis (pregões, dispensas, resultados).

## Decisão
**PostgreSQL 18** é a fonte oficial de todos os dados — brutos,
normalizados e analíticos. **OpenSearch** é sempre um índice
derivado, reconstituível integralmente a partir do Postgres, nunca
fonte primária de nenhum dado.

## Consequências
- Qualquer inconsistência em OpenSearch é resolvida por reindexação
  total a partir do Postgres, nunca por edição direta do índice.
- A adoção do OpenSearch pode ser adiada até que o volume de dados
  justifique (ver ADR-005) — o MVP pode operar com busca via Postgres
  (LIKE / trigram) sem bloquear a validação do produto.

## Alternativas consideradas
- **Elasticsearch/OpenSearch como fonte adicional de verdade** —
  descartado: duplicaria a responsabilidade de consistência entre
  dois sistemas de armazenamento.
