# ADR-004: Validação de Matching via Spike Isolado Antes da Arquitetura Completa

**Status:** Aceito

## Contexto
O matching fornecedor↔oportunidade (via CATMAT/CATSER) é o núcleo de
valor comercial do produto — é o que gera "Oportunidade detectada,
94% de compatibilidade". É também a parte tecnicamente mais incerta
da plataforma. Construir toda a Fase 0–2 (fundação, integrações,
catálogo completo) antes de validar esse mecanismo é o maior risco
de retrabalho do projeto.

## Decisão
Antes de comprometer a arquitetura modular completa, construir um
**spike isolado e descartável** — fora do padrão de módulos, sem
RBAC/multitenancy completos — que valide o algoritmo de matching
contra uma amostra real de dados do PNCP.

## Consequências
- O código do spike não precisa (e provavelmente não deve) virar
  código de produção diretamente.
- A Fase 2 (Catálogo, dentro da arquitetura modular definitiva) só
  começa depois que o spike comprovar que o matching produz
  resultados úteis com dados reais.
- Se o spike não convencer, a prioridade do roadmap muda antes de
  qualquer investimento maior em fundação/infraestrutura.

## Alternativas consideradas
- **Construir o matching já dentro da arquitetura modular completa**
  — descartado: atrasaria a validação do risco mais crítico do
  produto atrás de semanas de trabalho de infraestrutura.
