# ADR-001: Monólito Modular

**Status:** Aceito

## Contexto
A plataforma é um SaaS B2B com múltiplos domínios (pregões, catálogo,
radar, inteligência de preços, integrações externas). Uma arquitetura
de microserviços desde o início era uma opção considerada.

## Decisão
Adotar **monólito modular** (Laravel, módulos isolados em
`app/Modules/*`), não microserviços.

## Consequências
- Deploy simples, menor custo operacional, debugging mais fácil,
  transações consistentes entre módulos.
- Acoplamento entre módulos exige disciplina: comunicação entre
  módulos só através de interfaces internas bem definidas
  (Services/Actions), nunca acesso direto a Model de outro módulo.
- Extração futura de um módulo específico como serviço isolado deve
  ser mantida possível, mas não implementada prematuramente.

## Alternativas consideradas
- **Microserviços desde o dia 1** — descartado: adiciona complexidade
  operacional (deploy, observabilidade, transações distribuídas) sem
  necessidade de escala validada nesta fase do produto.
