# ADR-003: IA como Camada Auxiliar de Interpretação

**Status:** Aceito

## Contexto
A plataforma usa IA para resumir editais, sugerir classificação
CATMAT/CATSER, explicar variações de preço e destacar riscos. Existe
o risco de a IA se tornar, na prática, fonte de dados em vez de
camada de leitura sobre dados já calculados.

## Decisão
IA nunca gera números, scores ou classificações finais sem caminho
de revisão humana disponível. O fluxo obrigatório é:

```
Dados → Algoritmos/Regras → Indicadores → IA → Interpretação
```

Nunca:

```
Pergunta → IA → Número inventado
```

## Consequências
- Toda saída de IA deve ser rastreável até um dado ou cálculo real
  subjacente (auditável).
- Qualquer sugestão de IA (ex.: classificação CATMAT) precisa de
  campo de revisão/aprovação humana no schema — nunca é aplicada
  como definitiva sem esse caminho.
- O Score de Competitividade permanece um indicador de apoio à
  decisão, nunca uma garantia — isso deve ser reforçado na interface,
  não só no cálculo.

## Alternativas consideradas
- **IA como motor de cálculo direto de scores/preços** — descartado:
  risco de alucinação e de comprometer a credibilidade do produto
  como ferramenta de decisão comercial.
